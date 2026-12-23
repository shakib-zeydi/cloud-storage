import { Cloud } from "lucide-react"

export function AuthLoading() {
  return (
    <main className="flex min-h-svh items-center justify-center bg-background px-6">
      <div
        role="status"
        aria-live="polite"
        className="flex w-full max-w-sm flex-col items-center text-center"
      >
        <div className="relative flex size-28 items-center justify-center">
          <div className="absolute inset-0 rounded-full bg-primary/5 motion-safe:animate-pulse" />
          <div className="absolute inset-2 rounded-full border border-primary/10" />
          <div className="absolute inset-2 rounded-full border-2 border-transparent border-t-primary/70 motion-safe:animate-spin" />
          <span className="relative flex size-14 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-lg shadow-primary/20">
            <Cloud className="size-7" aria-hidden="true" />
          </span>
        </div>
        <p className="mt-6 text-sm font-bold">یک لحظه صبر کنید</p>
        <p className="mt-2 text-sm leading-7 text-muted-foreground">
          در حال بررسی وضعیت ورود به فضای ابری شما هستیم.
        </p>
        <span className="mt-6 text-xs font-medium text-primary/70">
          فضای ابری، همیشه همراه شما
        </span>
      </div>
    </main>
  )
}
