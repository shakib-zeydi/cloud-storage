"use client"

import Link from "next/link"
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import { zodResolver } from "@hookform/resolvers/zod"
import axios from "axios"
import { ArrowRight, ShieldCheck, UserRound } from "lucide-react"
import { useRouter } from "nextjs-toploader/app"
import { useForm, useWatch } from "react-hook-form"
import { toast } from "sonner"
import * as z from "zod"

import { Button } from "@/components/ui/button"
import { Field, FieldError, FieldLabel } from "@/components/ui/field"
import { Input } from "@/components/ui/input"
import { PasswordInput } from "@/components/ui/password-input"
import { Spinner } from "@/components/ui/spinner"
import {
  authenticationMutation,
  authenticationQuery,
} from "@/services/auth/queries"
import type { IApiResponse, IUser } from "@/services/auth/types"

const profileSchema = z
  .object({
    name: z
      .string()
      .trim()
      .min(1, "نام و نام خانوادگی را وارد کنید.")
      .max(255, "نام نمی‌تواند بیشتر از ۲۵۵ نویسه باشد."),
    email: z
      .string()
      .trim()
      .toLowerCase()
      .pipe(
        z
          .email("ایمیل معتبر وارد کنید.")
          .max(255, "ایمیل نمی‌تواند بیشتر از ۲۵۵ نویسه باشد.")
      ),
    current_password: z.string(),
    password: z
      .string()
      .refine(
        (value) => !value || value.length >= 8,
        "رمز عبور باید حداقل ۸ نویسه باشد."
      ),
    password_confirmation: z.string(),
  })
  .refine((values) => values.password === values.password_confirmation, {
    path: ["password_confirmation"],
    message: "تکرار رمز عبور مطابقت ندارد.",
  })

type ProfileValues = z.infer<typeof profileSchema>

function ProfileForm({ user }: { user: IUser }) {
  const router = useRouter()
  const queryClient = useQueryClient()
  const mutation = useMutation(authenticationMutation.updateProfile())
  const {
    register,
    handleSubmit,
    setError,
    reset,
    control,
    formState: { errors },
  } = useForm<ProfileValues>({
    resolver: zodResolver(profileSchema),
    defaultValues: {
      name: user.name,
      email: user.email,
      current_password: "",
      password: "",
      password_confirmation: "",
    },
  })
  const email = useWatch({ control, name: "email" })
  const password = useWatch({ control, name: "password" })
  const emailChanged = email.trim().toLowerCase() !== user.email
  const passwordChanged = !!password

  const onSubmit = (values: ProfileValues) => {
    const changedEmail = values.email !== user.email
    if ((changedEmail || values.password) && !values.current_password) {
      setError("current_password", {
        message: "برای تغییر ایمیل یا رمز عبور، رمز عبور فعلی را وارد کنید.",
      })
      return
    }
    mutation.mutate(
      {
        name: values.name,
        email: values.email,
        ...(values.password
          ? {
              password: values.password,
              password_confirmation: values.password_confirmation,
            }
          : {}),
        ...(values.current_password
          ? { current_password: values.current_password }
          : {}),
      },
      {
        onSuccess: (response) => {
          queryClient.setQueryData<IApiResponse>(
            authenticationQuery.user().queryKey,
            (previous) =>
              previous?.data
                ? {
                    ...previous,
                    data: {
                      ...previous.data,
                      name: values.name,
                      email: values.email,
                      email_verified_at: changedEmail
                        ? null
                        : previous.data.email_verified_at,
                    },
                  }
                : previous
          )
          reset({
            ...values,
            current_password: "",
            password: "",
            password_confirmation: "",
          })
          toast.success(
            changedEmail
              ? "اطلاعات ذخیره شد. برای ادامه، ایمیل جدید خود را تأیید کنید."
              : response.message || "اطلاعات شما ذخیره شد."
          )
          if (changedEmail) router.replace("/verify-email")
          else
            void queryClient.invalidateQueries({
              queryKey: authenticationQuery.user().queryKey,
            })
        },
        onError: (error) => {
          if (
            axios.isAxiosError<{ errors?: Record<string, string[]> }>(error) &&
            error.response?.status === 422
          ) {
            let hasFieldError = false
            for (const field of [
              "name",
              "email",
              "current_password",
              "password",
              "password_confirmation",
            ] as const) {
              const message = error.response.data.errors?.[field]?.[0]
              if (message) {
                setError(field, { type: "server", message })
                hasFieldError = true
              }
            }
            if (hasFieldError) return
          }
          toast.error("ذخیره اطلاعات انجام نشد. لطفاً دوباره تلاش کنید.")
        },
      }
    )
  }

  return (
    <form onSubmit={handleSubmit(onSubmit)} noValidate className="space-y-6">
      <div className="grid gap-5 sm:grid-cols-2">
        <Field data-invalid={!!errors.name}>
          <FieldLabel htmlFor="name">نام و نام خانوادگی</FieldLabel>
          <Input
            id="name"
            autoComplete="name"
            className="h-11 rounded-xl"
            aria-invalid={!!errors.name}
            aria-describedby={errors.name ? "name-error" : undefined}
            {...register("name")}
          />
          <FieldError id="name-error" errors={[errors.name]} />
        </Field>
        <Field data-invalid={!!errors.email}>
          <FieldLabel htmlFor="email">ایمیل</FieldLabel>
          <Input
            id="email"
            type="email"
            autoComplete="email"
            dir="ltr"
            className="h-11 rounded-xl text-left"
            aria-invalid={!!errors.email}
            aria-describedby="email-help email-error"
            {...register("email")}
          />
          <FieldError id="email-error" errors={[errors.email]} />
          <p
            id="email-help"
            className="text-xs leading-6 text-muted-foreground"
          >
            با تغییر ایمیل، تأیید دوباره ایمیل جدید برای دسترسی به داشبورد لازم
            است.
          </p>
        </Field>
      </div>
      <div className="border-t pt-6">
        <h2 className="font-bold">تغییر رمز عبور</h2>
        <p className="mt-1 text-sm text-muted-foreground">
          برای حفظ رمز فعلی، این بخش را خالی بگذارید.
        </p>
      </div>
      <div className="grid gap-5 sm:grid-cols-2">
        <Field data-invalid={!!errors.password}>
          <FieldLabel htmlFor="password">رمز عبور جدید</FieldLabel>
          <PasswordInput
            id="password"
            dir="ltr"
            autoComplete="new-password"
            className="h-11 rounded-xl"
            aria-invalid={!!errors.password}
            aria-describedby={errors.password ? "password-error" : undefined}
            {...register("password")}
          />
          <FieldError id="password-error" errors={[errors.password]} />
        </Field>
        <Field data-invalid={!!errors.password_confirmation}>
          <FieldLabel htmlFor="password_confirmation">
            تکرار رمز عبور جدید
          </FieldLabel>
          <PasswordInput
            id="password_confirmation"
            dir="ltr"
            autoComplete="new-password"
            className="h-11 rounded-xl"
            aria-invalid={!!errors.password_confirmation}
            aria-describedby={
              errors.password_confirmation ? "confirmation-error" : undefined
            }
            {...register("password_confirmation")}
          />
          <FieldError
            id="confirmation-error"
            errors={[errors.password_confirmation]}
          />
        </Field>
      </div>
      <Field data-invalid={!!errors.current_password}>
        <FieldLabel htmlFor="current_password">
          رمز عبور فعلی{" "}
          {emailChanged || passwordChanged
            ? "(الزامی)"
            : "(در صورت تغییر ایمیل یا رمز عبور)"}
        </FieldLabel>
        <PasswordInput
          id="current_password"
          dir="ltr"
          autoComplete="current-password"
          className="h-11 rounded-xl"
          aria-invalid={!!errors.current_password}
          aria-describedby={
            errors.current_password ? "current-password-error" : undefined
          }
          {...register("current_password")}
        />
        <FieldError
          id="current-password-error"
          errors={[errors.current_password]}
        />
      </Field>
      <Button
        type="submit"
        disabled={mutation.isPending}
        className="h-11 rounded-xl px-6 font-bold"
      >
        {mutation.isPending && <Spinner fontSize={16} />} ذخیره تغییرات
      </Button>
    </form>
  )
}

export default function UserProfilePage() {
  const { data } = useQuery(authenticationQuery.user())
  if (!data?.data) return null
  const user = data.data
  return (
    <main className="min-h-svh bg-background px-4 py-8 sm:px-7">
      <div className="mx-auto max-w-3xl">
        <Link
          href="/dashboard"
          className="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-primary"
        >
          <ArrowRight className="size-4" /> بازگشت به داشبورد
        </Link>
        <div className="mt-8 flex items-center gap-4">
          <span className="flex size-14 items-center justify-center rounded-2xl bg-primary/10 text-primary">
            <UserRound className="size-7" />
          </span>
          <div>
            <h1 className="text-2xl font-bold">پروفایل کاربری</h1>
            <p className="mt-1 text-sm text-muted-foreground">
              اطلاعات حساب خود را مشاهده و ویرایش کنید.
            </p>
          </div>
        </div>
        <div className="mt-8 rounded-3xl border bg-card p-5 shadow-xl shadow-primary/5 sm:p-8">
          <div className="mb-7 flex items-center gap-2 text-sm text-muted-foreground">
            <ShieldCheck className="size-4 text-primary" /> اطلاعات حساب شما
          </div>
          <ProfileForm key={user.id} user={user} />
        </div>
      </div>
    </main>
  )
}
