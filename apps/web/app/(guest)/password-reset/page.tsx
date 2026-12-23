import Link from "next/link"
import RecoveryLayout from "@/components/auth/recovery-layout"

export default function PasswordResetPage() {
  return (
    <RecoveryLayout>
      <div className="space-y-4">
        <h1 className="text-3xl font-bold">لینک بازیابی نامعتبر است</h1>
        <p className="text-sm leading-7 text-muted-foreground">
          برای دریافت لینک جدید، دوباره درخواست بازیابی رمز عبور کنید.
        </p>
        <Link
          href="/forgot-password"
          className="text-sm font-medium text-primary hover:underline"
        >
          درخواست لینک بازیابی
        </Link>
      </div>
    </RecoveryLayout>
  )
}
