import Link from "next/link"
import Image from "next/image"

import { Cloud } from "lucide-react"

import LoginForm from "@/components/auth/login-form"

export default function LoginPage() {
  return (
    <main className="min-h-svh bg-background">
      <div className="grid min-h-svh bg-card lg:grid-cols-[2fr_3fr]">
        <section className="flex flex-col px-6 py-4 sm:px-12 lg:col-start-2 lg:row-start-1 lg:px-14 xl:px-20">
          <Link
            href="/"
            className="flex w-fit items-center gap-3 font-bold text-foreground"
          >
            <span className="flex size-11 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-lg shadow-primary/20">
              <Cloud className="size-6" aria-hidden="true" />
            </span>
            <span>
              فایل کلاد{" "}
              <span className="block text-xs font-normal text-muted-foreground">
                همیشه همراه شما
              </span>
            </span>
          </Link>
          <div className="flex flex-1 items-center justify-center py-4">
            <div className="w-full max-w-md">
              <LoginForm />
            </div>
          </div>
        </section>
        <aside className="relative hidden overflow-hidden bg-[#102a55] text-white lg:col-start-1 lg:row-start-1 lg:block">
          <Image
            src="/register-cloud-storage.png"
            alt=""
            fill
            preload={true}
            sizes="40vw"
            className="object-cover"
          />
          <div className="absolute inset-x-0 top-0 px-8 pt-8 xl:px-10 xl:pt-10">
            <div className="w-full rounded-2xl border border-white/15 bg-[#071b3a]/90 px-5 py-3 shadow-xl backdrop-blur-md">
              <span className="mb-2 block text-xs font-semibold tracking-wide text-blue-200">
                فایل کلاد، همیشه همراه شما
              </span>
              <h2 className="text-xl leading-relaxed font-bold text-white xl:text-2xl">
                دنیای فایل‌هایت، یک‌جا
              </h2>
              <p className="mt-1 text-sm leading-6 text-blue-50">
                فایل‌هایت را همیشه و همه‌جا همراه داشته باش.
              </p>
            </div>
          </div>
        </aside>
      </div>
    </main>
  )
}
