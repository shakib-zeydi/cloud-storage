"use client"

import Link from "next/link"
import { useMutation, useQuery } from "@tanstack/react-query"
import axios from "axios"
import { Cloud, MailCheck, Send } from "lucide-react"
import { redirect } from "next/navigation"
import { toast } from "sonner"

import { Button } from "@/components/ui/button"
import { useAuthRefetchError } from "@/components/auth/use-auth-refetch-error"
import { Spinner } from "@/components/ui/spinner"
import {
  authenticationMutation,
  authenticationQuery,
} from "@/services/auth/queries"

export default function VerifyEmailPage() {
  const {
    data,
    error,
    errorUpdatedAt,
    isError,
    isPending,
    isRefetchError,
    refetch,
  } = useQuery(authenticationQuery.user())
  useAuthRefetchError({ error, errorUpdatedAt, isRefetchError })
  const mutation = useMutation(authenticationMutation.resendVerification())

  if (axios.isAxiosError(error) && error.response?.status === 401) {
    redirect("/login")
  }

  if (isError && !data) {
    return <div>امکان بررسی وضعیت ورود وجود ندارد.</div>
  }

  if (isPending || !data) {
    return <div>در حال بررسی...</div>
  }

  if (!data.data) {
    redirect("/login")
  }

  if (data.data.email_verified_at) {
    redirect("/dashboard")
  }

  const resendEmail = () => {
    mutation.mutate(undefined, {
      onSuccess: (response) => {
        toast.success(response.message || "ایمیل تأیید ارسال شد.")
        void refetch()
      },
      onError: (requestError) => {
        if (
          axios.isAxiosError(requestError) &&
          requestError.response?.status === 429
        ) {
          toast.error(
            "تعداد درخواست‌ها بیش از حد مجاز است. لطفاً کمی بعد دوباره تلاش کنید."
          )
          return
        }
        toast.error("ارسال ایمیل تأیید انجام نشد. لطفاً دوباره تلاش کنید.")
      },
    })
  }

  return (
    <main className="flex min-h-svh flex-col bg-background px-6 py-6">
      <Link
        href="/"
        className="flex w-fit items-center gap-3 font-bold text-foreground"
      >
        <span className="flex size-11 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-lg shadow-primary/20">
          <Cloud className="size-6" aria-hidden="true" />
        </span>
        <span>
          فضای ابری{" "}
          <span className="block text-xs font-normal text-muted-foreground">
            همیشه همراه شما
          </span>
        </span>
      </Link>
      <div className="flex flex-1 items-center justify-center py-10">
        <div className="w-full max-w-md rounded-3xl border bg-card p-8 text-center shadow-xl shadow-primary/5 sm:p-10">
          <span className="mx-auto mb-6 flex size-16 items-center justify-center rounded-2xl bg-primary/10 text-primary">
            <MailCheck className="size-8" aria-hidden="true" />
          </span>
          <span className="text-xs font-semibold text-primary">
            یک قدم تا ورود به فضای ابری
          </span>
          <h1 className="mt-3 text-2xl font-bold tracking-tight">
            ایمیل خود را تأیید کنید
          </h1>
          <p className="mt-4 text-sm leading-7 text-muted-foreground">
            ایمیل حساب شما هنوز تأیید نشده است. برای دسترسی به امکانات داشبورد،
            ابتدا روی لینک تأیید ارسال‌شده به ایمیلتان کلیک کنید.
          </p>
          <p
            dir="ltr"
            className="mt-4 rounded-xl bg-muted px-4 py-3 text-sm font-medium break-all"
          >
            {data.data.email}
          </p>
          <p className="mt-4 text-xs leading-6 text-muted-foreground">
            ایمیل را پیدا نمی‌کنید؟ پوشه هرزنامه را هم بررسی کنید یا دوباره
            درخواست ارسال دهید.
          </p>
          <Button
            onClick={resendEmail}
            disabled={mutation.isPending}
            className="mt-6 h-11 w-full rounded-xl font-bold shadow-lg shadow-primary/20"
          >
            {mutation.isPending ? (
              <Spinner fontSize={16} />
            ) : (
              <Send className="size-4" aria-hidden="true" />
            )}
            ارسال مجدد ایمیل تأیید
          </Button>
        </div>
      </div>
    </main>
  )
}
