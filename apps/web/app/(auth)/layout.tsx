"use client"

import axios from "axios"
import { useQuery } from "@tanstack/react-query"
import { redirect } from "next/navigation"

import { authenticationQuery } from "@/services/auth/queries"

export default function AuthLayout({
  children,
}: {
  children: React.ReactNode
}) {
  const { data, error, isError, isFetching } = useQuery(
    authenticationQuery.user()
  )

  const isUnauthenticated =
    axios.isAxiosError(error) && error.response?.status === 401

  if (isUnauthenticated) {
    redirect("/login")
  }

  if (isError) {
    return <div>امکان بررسی وضعیت ورود وجود ندارد.</div>
  }

  if (isFetching) {
    return <div>در حال بررسی...</div>
  }

  if (!data?.data) {
    redirect("/login")
  }

  if (!data.data.email_verified_at) {
    redirect("/verify-email")
  }

  return <>{children}</>
}
