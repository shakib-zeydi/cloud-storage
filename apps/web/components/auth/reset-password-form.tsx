"use client"

import Link from "next/link"
import { useRouter } from "nextjs-toploader/app"
import { useForm } from "react-hook-form"
import { zodResolver } from "@hookform/resolvers/zod"
import { useMutation } from "@tanstack/react-query"
import axios from "axios"
import { toast } from "sonner"
import { resetPasswordSchema, type ResetPasswordSchema } from "@/schemas/auth"
import { authenticationMutation } from "@/services/auth/queries"
import { Button } from "@/components/ui/button"
import {
  Field,
  FieldDescription,
  FieldError,
  FieldGroup,
  FieldLabel,
} from "@/components/ui/field"
import { Input } from "@/components/ui/input"
import { PasswordInput } from "@/components/ui/password-input"
import { Spinner } from "@/components/ui/spinner"

export default function ResetPasswordForm({
  token,
  email,
}: {
  token: string
  email: string
}) {
  const router = useRouter()
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm<ResetPasswordSchema>({
    resolver: zodResolver(resetPasswordSchema),
    defaultValues: { email, password: "", password_confirmation: "" },
  })
  const mutation = useMutation(authenticationMutation.resetPassword())

  const onSubmit = (values: ResetPasswordSchema) => {
    mutation.mutate(
      { ...values, token },
      {
        onSuccess: (response) => {
          toast.success(response.message || "رمز عبور با موفقیت تغییر کرد.")
          router.push("/login")
        },
        onError: (error) => {
          if (
            axios.isAxiosError<{ errors?: Record<string, string[]> }>(error) &&
            error.response?.status === 422
          ) {
            let hasFieldError = false
            for (const field of [
              "email",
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
          toast.error("بازیابی رمز عبور انجام نشد. لطفاً دوباره تلاش کنید.")
        },
      }
    )
  }

  return (
    <form
      className="flex flex-col gap-6"
      noValidate
      onSubmit={handleSubmit(onSubmit)}
    >
      <FieldGroup className="gap-3 **:data-[slot=field]:gap-1.5">
        <div className="mb-1 space-y-1.5 text-start">
          <span className="text-xs font-semibold text-primary">
            یک شروع تازه
          </span>
          <h1 className="text-3xl font-bold tracking-tight">
            تعیین رمز عبور جدید
          </h1>
          <p className="text-sm leading-7 text-muted-foreground">
            ایمیل و رمز عبور جدید خود را وارد کنید.
          </p>
        </div>
        <Field data-invalid={!!errors.email}>
          <FieldLabel htmlFor="email">ایمیل</FieldLabel>
          <Input
            id="email"
            {...register("email")}
            aria-invalid={!!errors.email}
            aria-describedby={errors.email ? "email-error" : undefined}
            type="email"
            autoComplete="email"
            dir="ltr"
            required
            className="h-10 rounded-xl bg-background px-4 text-left"
          />
          <FieldError id="email-error" errors={[errors.email]} />
        </Field>
        <Field data-invalid={!!errors.password}>
          <FieldLabel htmlFor="password">رمز عبور جدید</FieldLabel>
          <PasswordInput
            id="password"
            {...register("password")}
            aria-invalid={!!errors.password}
            aria-describedby={errors.password ? "password-error" : undefined}
            autoComplete="new-password"
            dir="ltr"
            required
            className="h-10 rounded-xl bg-background px-4"
          />
          <FieldError id="password-error" errors={[errors.password]} />
        </Field>
        <Field data-invalid={!!errors.password_confirmation}>
          <FieldLabel htmlFor="confirm-password">تکرار رمز عبور</FieldLabel>
          <PasswordInput
            id="confirm-password"
            {...register("password_confirmation")}
            aria-invalid={!!errors.password_confirmation}
            aria-describedby={
              errors.password_confirmation
                ? "confirm-password-error"
                : undefined
            }
            autoComplete="new-password"
            dir="ltr"
            required
            className="h-10 rounded-xl bg-background px-4"
          />
          <FieldError
            id="confirm-password-error"
            errors={[errors.password_confirmation]}
          />
        </Field>
        <Field>
          <Button
            type="submit"
            disabled={mutation.isPending}
            className="h-10 rounded-xl font-bold shadow-lg shadow-primary/20"
          >
            ذخیره رمز عبور {mutation.isPending && <Spinner fontSize={15} />}
          </Button>
          <FieldDescription className="text-center">
            <Link href="/forgot-password">درخواست لینک بازیابی جدید</Link>
          </FieldDescription>
        </Field>
      </FieldGroup>
    </form>
  )
}
