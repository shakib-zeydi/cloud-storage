"use client"

import { useEffect } from "react"
import axios from "axios"
import { toast } from "sonner"

export function useAuthRefetchError({
  error,
  errorUpdatedAt,
  isRefetchError,
}: {
  error: unknown
  errorUpdatedAt: number
  isRefetchError: boolean
}) {
  useEffect(() => {
    if (
      !isRefetchError ||
      (axios.isAxiosError(error) && error.response?.status === 401)
    ) {
      return
    }

    toast.error(
      "بررسی مجدد وضعیت ورود انجام نشد. اتصال خود را بررسی کنید یا بعداً دوباره تلاش کنید.",
      {
        id: "auth-refetch-error",
      }
    )
  }, [error, errorUpdatedAt, isRefetchError])
}
