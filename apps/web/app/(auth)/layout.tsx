"use client"

import axios from "axios"
import { useQuery } from "@tanstack/react-query"
import { redirect } from "next/navigation"

import { authenticationQuery } from "@/services/auth/queries"
import { AuthLoading } from "@/components/auth/auth-loading"
import { useAuthRefetchError } from "@/components/auth/use-auth-refetch-error"

export default function AuthLayout({
  children,
}: {
  children: React.ReactNode
}) {
  const { data, error, errorUpdatedAt, isError, isPending, isRefetchError } =
    useQuery(authenticationQuery.user())
  useAuthRefetchError({ error, errorUpdatedAt, isRefetchError })

  const isUnauthenticated =
    axios.isAxiosError(error) && error.response?.status === 401

  if (isUnauthenticated) {
    redirect("/login")
  }

  if (isError && !data) {
    return <div>امکان بررسی وضعیت ورود وجود ندارد.</div>
  }

  if (isPending) {
    return <AuthLoading />
  }

  if (!data?.data) {
    redirect("/login")
  }

  if (!data.data.email_verified_at) {
    redirect("/verify-email")
  }

  return <>{children}</>
}
