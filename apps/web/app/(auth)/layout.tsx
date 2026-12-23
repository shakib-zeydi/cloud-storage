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
  const { data, error, isError } = useQuery(authenticationQuery.user())

  const isUnauthenticated =
    axios.isAxiosError(error) && error.response?.status === 401

  if (isUnauthenticated) {
    redirect("/login")
  }

  if (isError) {
    return <div>امکان بررسی وضعیت ورود وجود ندارد.</div>
  }

  if (!data?.data) {
    return <div>اطلاعات کاربر دریافت نشد.</div>
  }

  return <>{children}</>
}
