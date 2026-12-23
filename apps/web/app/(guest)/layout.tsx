"use client"

import axios from "axios"
import { useEffect } from "react"
import { useQuery } from "@tanstack/react-query"
import { useRouter } from "next/navigation"

import { authenticationQuery } from "@/services/auth/queries"
import { AuthLoading } from "@/components/auth/auth-loading"
import { useAuthRefetchError } from "@/components/auth/use-auth-refetch-error"

export default function GuestLayout({
  children,
}: {
  children: React.ReactNode
}) {
  const router = useRouter()
  const { data, error, errorUpdatedAt, isPending, isError, isRefetchError } =
    useQuery(authenticationQuery.user())
  useAuthRefetchError({ error, errorUpdatedAt, isRefetchError })

  const isGuest = axios.isAxiosError(error) && error.response?.status === 401
  const user = data?.data
  const destination =
    !isGuest && user
      ? user.email_verified_at
        ? "/dashboard"
        : "/verify-email"
      : null

  useEffect(() => {
    if (destination) {
      router.replace(destination)
    }
  }, [destination, router])

  if (isGuest) {
    return <>{children}</>
  }

  if (destination) {
    return <AuthLoading />
  }

  if (isPending) {
    return <AuthLoading />
  }

  if (isError) {
    return <div>امکان بررسی وضعیت ورود وجود ندارد.</div>
  }

  return <>{children}</>
}
