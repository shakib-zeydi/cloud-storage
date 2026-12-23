import RecoveryLayout from "@/components/auth/recovery-layout"
import ResetPasswordForm from "@/components/auth/reset-password-form"

export default async function PasswordResetPage({
  params,
  searchParams,
}: {
  params: Promise<{ token: string }>
  searchParams: Promise<{ email?: string | string[] }>
}) {
  const { token } = await params
  const { email } = await searchParams
  return (
    <RecoveryLayout>
      <ResetPasswordForm
        token={token}
        email={typeof email === "string" ? email : ""}
      />
    </RecoveryLayout>
  )
}
