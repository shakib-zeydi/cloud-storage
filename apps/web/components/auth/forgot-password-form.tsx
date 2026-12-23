"use client"

import Link from "next/link"
import { useForm } from "react-hook-form"
import { zodResolver } from "@hookform/resolvers/zod"
import { useMutation } from "@tanstack/react-query"
import axios from "axios"
import { toast } from "sonner"
import { forgotPasswordSchema, type ForgotPasswordSchema } from "@/schemas/auth"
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
import { Spinner } from "@/components/ui/spinner"

export default function ForgotPasswordForm() {
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm<ForgotPasswordSchema>({
    resolver: zodResolver(forgotPasswordSchema),
    defaultValues: { email: "" },
  })
  const mutation = useMutation(authenticationMutation.forgotPassword())

  const onSubmit = (values: ForgotPasswordSchema) => {
    mutation.mutate(values, {
      onSuccess: (response) =>
        toast.success(response.message || "لینک بازیابی رمز عبور ارسال شد."),
      onError: (error) => {
        if (
          axios.isAxiosError<{ errors?: Record<string, string[]> }>(error) &&
          error.response?.status === 422
        ) {
          const message = error.response.data.errors?.email?.[0]
          if (message) {
            setError("email", { type: "server", message })
            return
          }
        }
        toast.error("ارسال لینک بازیابی انجام نشد. لطفاً دوباره تلاش کنید.")
      },
    })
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
            دوباره به فضای خود دسترسی پیدا کنید
          </span>
          <h1 className="text-3xl font-bold tracking-tight">
            فراموشی رمز عبور
          </h1>
          <p className="text-sm leading-7 text-muted-foreground">
            ایمیل حساب کاربری خود را وارد کنید تا لینک بازیابی رمز عبور برایتان
            ارسال شود.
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
        <Field>
          <Button
            type="submit"
            disabled={mutation.isPending}
            className="h-10 rounded-xl font-bold shadow-lg shadow-primary/20"
          >
            ارسال لینک بازیابی {mutation.isPending && <Spinner fontSize={15} />}
          </Button>
          <FieldDescription className="text-center">
            <Link href="/login">بازگشت به ورود</Link>
          </FieldDescription>
        </Field>
      </FieldGroup>
    </form>
  )
}
