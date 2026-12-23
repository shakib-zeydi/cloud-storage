"use client"

import Link from "next/link"
import { useRouter } from "nextjs-toploader/app"

import { useForm } from "react-hook-form"
import { zodResolver } from "@hookform/resolvers/zod"
import { useMutation, useQueryClient } from "@tanstack/react-query"
import axios from "axios"
import { toast } from "sonner"

import { cn } from "@/lib/utils"
import { registerSchema, type RegisterSchema } from "@/schemas/auth"
import { authenticationMutation } from "@/services/auth/queries"

import { Button } from "@/components/ui/button"
import {
  Field,
  FieldDescription,
  FieldError,
  FieldGroup,
  FieldLabel,
  FieldSeparator,
} from "@/components/ui/field"
import { Input } from "@/components/ui/input"
import { PasswordInput } from "@/components/ui/password-input"
import { Spinner } from "@/components/ui/spinner"

export default function RegisterForm({
  className,
  ...props
}: React.ComponentProps<"form">) {
  const router = useRouter()
  const queryClient = useQueryClient()

  const {
    register,
    handleSubmit,
    setError,
    reset,
    formState: { errors },
  } = useForm<RegisterSchema>({
    resolver: zodResolver(registerSchema),
    defaultValues: {
      name: "",
      email: "",
      password: "",
      password_confirmation: "",
    },
  })

  const mutation = useMutation(authenticationMutation.register())

  const onSubmit = (values: RegisterSchema) => {
    mutation.mutate(values, {
      onSuccess: async (response) => {
        reset()
        toast.success(response.message || "ثبت‌نام با موفقیت انجام شد.")
        await queryClient.invalidateQueries({ queryKey: ["auth", "user"] })
        router.push("/dashboard")
      },
      onError: (error) => {
        if (
          axios.isAxiosError<{
            message?: string
            errors?: Record<string, string[]>
          }>(error) &&
          error.response?.status === 422
        ) {
          const serverErrors = error.response.data.errors
          let hasFieldError = false
          for (const field of [
            "name",
            "email",
            "password",
            "password_confirmation",
          ] as const) {
            const message = serverErrors?.[field]?.[0]
            if (message) {
              setError(field, { type: "server", message })
              hasFieldError = true
            }
          }
          if (hasFieldError) return
        }
        toast.error("ثبت‌نام انجام نشد. لطفاً دوباره تلاش کنید.")
      },
    })
  }

  return (
    <form
      className={cn("flex flex-col gap-6", className)}
      {...props}
      noValidate
      onSubmit={handleSubmit(onSubmit)}
    >
      <FieldGroup className="gap-3 **:data-[slot=field]:gap-1.5">
        <div className="mb-1 space-y-1.5 text-start">
          <span className="text-xs font-semibold text-primary">
            شروعی تازه، فضایی برای همه‌چیز
          </span>
          <h1 className="text-3xl font-bold tracking-tight">
            حساب کاربری بسازید
          </h1>
          <p className="text-sm leading-7 text-muted-foreground">
            برای دسترسی به فضای ابری خود، اطلاعات زیر را وارد کنید.
          </p>
        </div>
        <Field data-invalid={!!errors.name}>
          <FieldLabel htmlFor="name">نام و نام خانوادگی</FieldLabel>
          <Input
            id="name"
            {...register("name")}
            aria-invalid={!!errors.name}
            aria-describedby={errors.name ? "name-error" : undefined}
            type="text"
            autoComplete="name"
            className="h-10 rounded-xl bg-background px-4"
          />
          <FieldError id="name-error" errors={[errors.name]} />
        </Field>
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
            className="h-10 rounded-xl bg-background px-4 text-left"
          />
          <FieldError id="email-error" errors={[errors.email]} />
        </Field>
        <Field data-invalid={!!errors.password}>
          <FieldLabel htmlFor="password">رمز عبور</FieldLabel>
          <PasswordInput
            id="password"
            {...register("password")}
            aria-invalid={!!errors.password}
            aria-describedby={errors.password ? "password-error" : undefined}
            autoComplete="new-password"
            dir="ltr"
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
            dir="ltr"
            autoComplete="new-password"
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
            {mutation.isPending ? (
              <span className="flex items-center gap-1.5">
                ساخت حساب کاربری
                <Spinner fontSize={15} />
              </span>
            ) : (
              <span>ساخت حساب کاربری</span>
            )}
          </Button>
        </Field>
        <FieldSeparator>یا</FieldSeparator>
        <Field>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Button
              variant="outline"
              type="button"
              disabled={true}
              className="h-10 rounded-xl"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path
                  d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"
                  fill="currentColor"
                />
              </svg>
              ورود با گیت‌هاب
            </Button>
            <Button
              variant="outline"
              type="button"
              className="h-10 rounded-xl"
              onClick={() => {
                router.push(
                  `${process.env.NEXT_PUBLIC_SERVER_URL || "http://localhost:8000"}/auth/google/redirect`
                )
              }}
            >
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path
                  fill="#4285F4"
                  d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.07 5.07 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1Z"
                />
                <path
                  fill="#34A853"
                  d="M12 23c2.97 0 5.46-.98 7.28-2.65l-3.57-2.77c-.99.66-2.25 1.06-3.71 1.06-2.86 0-5.28-1.93-6.15-4.53H2.18v2.84A11 11 0 0 0 12 23Z"
                />
                <path
                  fill="#FBBC05"
                  d="M5.85 14.11a6.6 6.6 0 0 1 0-4.22V7.05H2.18a11 11 0 0 0 0 9.9l3.67-2.84Z"
                />
                <path
                  fill="#EA4335"
                  d="M12 5.36c1.62 0 3.06.56 4.21 1.64l3.15-3.15A10.6 10.6 0 0 0 12 1a11 11 0 0 0-9.82 6.05l3.67 2.84C6.72 7.29 9.14 5.36 12 5.36Z"
                />
              </svg>
              ورود با گوگل
            </Button>
          </div>
          <FieldDescription className="px-6 text-center">
            حساب کاربری دارید؟ <Link href="/login">وارد شوید</Link>
          </FieldDescription>
        </Field>
      </FieldGroup>
    </form>
  )
}
