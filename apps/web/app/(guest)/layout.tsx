"use client"

import axios from "axios"
import { useQuery } from "@tanstack/react-query"
import { redirect } from "next/navigation"

import { authenticationQuery } from "@/services/auth/queries"

export default function GuestLayout({
  children,
}: {
  children: React.ReactNode
}) {
  const { data, error, isPending, isError } = useQuery(
    authenticationQuery.user()
  )

  const isGuest = axios.isAxiosError(error) && error.response?.status === 401
  const user = data?.data

  if (user && !isError) {
    redirect(user.email_verified_at ? "/dashboard" : "/verify-email")
  }

  if (isPending) {
    return <div>در حال بررسی...</div>
  }

  if (isGuest) {
    return <>{children}</>
  }

  if (isError) {
    return <div>امکان بررسی وضعیت ورود وجود ندارد.</div>
  }

  return <>{children}</>
}
