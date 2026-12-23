"use client"

import { useState } from "react"
import { useTheme } from "next-themes"
import { useQuery } from "@tanstack/react-query"
import {
  ArrowDownLeft,
  Cloud,
  FileImage,
  File,
  FileText,
  Film,
  HardDrive,
  Image,
  Music2,
  Search,
  ShieldCheck,
  Sparkles,
} from "lucide-react"

import { Input } from "@/components/ui/input"
import { cn, formatStorageSize } from "@/lib/utils"
import Sidebar from "@/components/dashboard/sidebar"
import Header from "@/components/dashboard/header"
import { authenticationQuery } from "@/services/auth/queries"
import { api } from "@/lib/api-client"
import { Button } from "@/components/ui/button"
import Link from "next/link"

type CategoryKey = "images" | "documents" | "videos" | "audio" | "other"
type RecentFile = {
  id: number
  name: string
  mime_type: string | null
  extension: string | null
  size: number
  created_at: string
}
type DashboardData = {
  categories: Record<CategoryKey, { count: number; size: number }>
  trash_size: number
  recent_files: RecentFile[]
}

const categories = [
  {
    key: "images",
    label: "تصاویر",
    icon: Image,
    color: "bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300",
    dot: "bg-blue-500",
  },
  {
    key: "documents",
    label: "اسناد",
    icon: FileText,
    color:
      "bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300",
    dot: "bg-violet-500",
  },
  {
    key: "videos",
    label: "ویدیوها",
    icon: Film,
    color:
      "bg-orange-50 text-orange-600 dark:bg-orange-500/15 dark:text-orange-300",
    dot: "bg-orange-500",
  },
  {
    key: "audio",
    label: "صداها",
    icon: Music2,
    color:
      "bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300",
    dot: "bg-emerald-500",
  },
  {
    key: "other",
    label: "سایر فایل‌ها",
    icon: File,
    color:
      "bg-slate-100 text-slate-600 dark:bg-slate-500/15 dark:text-slate-300",
    dot: "bg-slate-500",
  },
] satisfies {
  key: CategoryKey
  label: string
  icon: typeof File
  color: string
  dot: string
}[]

export default function DashboardPage() {
  const { data } = useQuery(authenticationQuery.user())
  const user = data?.data
  const dashboard = useQuery({
    queryKey: ["dashboard"],
    queryFn: async () =>
      (await api.get<{ data: DashboardData }>("/dashboard")).data.data,
  })
  const quotaPercentage = user?.quota_percentage ?? 0
  const [sidebarOpen, setSidebarOpen] = useState(false)
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false)
  const [search, setSearch] = useState("")
  const { setTheme } = useTheme()
  const [themeMenuOpen, setThemeMenuOpen] = useState(false)
  const filteredFiles = (dashboard.data?.recent_files ?? []).filter((file) =>
    file.name.includes(search.trim())
  )

  return (
    <div className="min-h-svh bg-[#f7f9fd] text-foreground dark:bg-background">
      {/* Dashboard Sidebar */}
      <Sidebar
        sidebarOpen={sidebarOpen}
        setSidebarOpen={setSidebarOpen}
        sidebarCollapsed={sidebarCollapsed}
      />

      <div
        className={cn(
          "transition-[padding] duration-300 lg:pr-64",
          sidebarCollapsed && "lg:pr-20"
        )}
      >
        {/* Dashboard Header */}
        <Header
          sidebarOpen={sidebarOpen}
          sidebarCollapsed={sidebarCollapsed}
          themeMenuOpen={themeMenuOpen}
          setTheme={setTheme}
          setSidebarOpen={setSidebarOpen}
          setSidebarCollapsed={setSidebarCollapsed}
          setThemeMenuOpen={setThemeMenuOpen}
        />

        <main className="mx-auto max-w-360 px-4 py-7 sm:px-7 lg:px-10 lg:py-9">
          <div className="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
              <p className="mb-2 text-xs font-semibold text-primary">
                فضای شما، به سبک خودتان
              </p>
              <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                به فایل کلاد خوش آمدید <span className="text-primary">.</span>
              </h1>
              <p className="mt-2 text-sm leading-7 text-muted-foreground">
                همه فایل‌های مهم شما، مرتب و همیشه در دسترس.
              </p>
            </div>
            <Link
              href="/files"
              className="rounded-full border bg-card px-3 py-1.5 text-xs text-primary hover:bg-muted"
            >
              مدیریت فایل‌ها
            </Link>
          </div>

          <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_310px]">
            <div className="min-w-0 space-y-7">
              <section className="relative overflow-hidden rounded-3xl bg-[#153c80] p-6 text-white sm:p-8">
                <div className="absolute -top-28 -left-8 size-72 rounded-full border border-white/10 bg-white/5" />
                <div className="absolute -bottom-32 left-24 size-64 rounded-full border border-white/10" />
                <div className="relative z-10 max-w-lg">
                  <div className="mb-5 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs text-blue-100">
                    <Sparkles className="size-3.5" /> یک جای امن برای ایده‌های
                    شما
                  </div>
                  <h2 className="text-xl leading-relaxed font-bold sm:text-2xl">
                    دنیای فایل‌هایت، یک‌جا
                  </h2>
                  <p className="mt-2 max-w-md text-sm leading-7 text-blue-100/85">
                    از خاطره‌ها تا پروژه‌های مهم؛ همه چیز را در فضای شخصی خود
                    کنار هم داشته باشید.
                  </p>
                  <div className="mt-6 flex items-center gap-2 text-xs font-medium text-blue-100">
                    <ShieldCheck className="size-4" /> فضای شخصی شما، همیشه
                    همراهتان
                  </div>
                </div>
                <Cloud
                  className="absolute bottom-0 left-5 hidden size-44 -rotate-12 text-white/10 sm:block"
                  strokeWidth={1}
                />
              </section>

              <section>
                <div className="mb-4 flex items-center justify-between">
                  <div>
                    <h2 className="font-bold">دسته‌بندی فایل‌ها</h2>
                    <p className="mt-1.5 text-xs text-muted-foreground">
                      نگاهی سریع به فضای شما
                    </p>
                  </div>
                  <span className="text-xs text-muted-foreground">
                    {categories.length.toLocaleString("fa-IR")} دسته‌بندی
                  </span>
                </div>
                <div className="grid grid-cols-1 gap-3 sm:gap-4 md:grid-cols-2 lg:grid-cols-5">
                  {categories.map(({ key, label, icon: Icon, color }) => (
                    <div
                      key={label}
                      className="rounded-2xl border bg-card p-4 shadow-sm shadow-slate-200/30 dark:shadow-none"
                    >
                      <div
                        className={cn(
                          "mb-5 flex size-11 items-center justify-center rounded-xl",
                          color
                        )}
                      >
                        <Icon className="size-5" />
                      </div>
                      <div className="flex items-center justify-between gap-2">
                        <h3 className="text-sm font-bold">{label}</h3>
                        <ArrowDownLeft className="size-4 text-muted-foreground/50" />
                      </div>
                      <p className="mt-2 text-xs text-muted-foreground">
                        {dashboard.data
                          ? `${dashboard.data.categories[key].count.toLocaleString("fa-IR")} فایل`
                          : "—"}
                      </p>
                      <p className="mt-4 border-t pt-3 text-xs font-semibold">
                        {dashboard.data
                          ? formatStorageSize(
                              dashboard.data.categories[key].size
                            )
                          : "—"}
                      </p>
                    </div>
                  ))}
                </div>
              </section>

              <section className="rounded-2xl border bg-card shadow-sm shadow-slate-200/30 dark:shadow-none">
                <div className="flex flex-wrap items-center justify-between gap-4 border-b p-5">
                  <div>
                    <h2 className="font-bold">فایل‌های اخیر</h2>
                    <p className="mt-1.5 text-xs text-muted-foreground">
                      پنج فایل آخری که بارگذاری کرده‌اید
                    </p>
                  </div>
                  <div className="relative w-full sm:w-52">
                    <Search className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                      value={search}
                      onChange={(event) => setSearch(event.target.value)}
                      placeholder="جست‌وجو در فایل‌های اخیر"
                      aria-label="جست‌وجو در فایل‌های اخیر"
                      className="h-10 rounded-xl bg-background pr-9 text-xs"
                    />
                  </div>
                </div>
                <div className="overflow-x-auto">
                  <table className="w-full min-w-125 text-right text-sm">
                    <thead className="text-xs text-muted-foreground">
                      <tr>
                        <th className="px-5 py-4 font-medium">نام فایل</th>
                        <th className="px-4 py-4 font-medium">نوع</th>
                        <th className="px-4 py-4 font-medium">تاریخ</th>
                        <th className="px-4 py-4 font-medium">اندازه</th>
                      </tr>
                    </thead>
                    <tbody>
                      {filteredFiles.map(
                        ({
                          id,
                          name,
                          mime_type,
                          extension,
                          created_at,
                          size,
                        }) => {
                          const Icon = mime_type?.startsWith("image/")
                            ? FileImage
                            : mime_type?.startsWith("video/")
                              ? Film
                              : mime_type?.startsWith("audio/")
                                ? Music2
                                : FileText
                          return (
                            <tr key={id} className="border-t border-border/60">
                              <td className="px-5 py-3">
                                <div className="flex items-center gap-3">
                                  <span
                                    className={cn(
                                      "flex size-10 shrink-0 items-center justify-center rounded-xl",
                                      "bg-primary/10 text-primary"
                                    )}
                                  >
                                    <Icon className="size-5" />
                                  </span>
                                  <span className="font-medium">{name}</span>
                                </div>
                              </td>
                              <td className="px-4 text-xs text-muted-foreground">
                                {extension ? extension.toUpperCase() : "فایل"}
                              </td>
                              <td className="px-4 text-xs text-muted-foreground">
                                {new Intl.DateTimeFormat("fa-IR", {
                                  dateStyle: "medium",
                                }).format(new Date(created_at))}
                              </td>
                              <td className="px-4 text-xs text-muted-foreground">
                                {formatStorageSize(size)}
                              </td>
                            </tr>
                          )
                        }
                      )}
                    </tbody>
                  </table>
                  {dashboard.isPending ? (
                    <p className="p-8 text-center text-sm text-muted-foreground">
                      در حال دریافت اطلاعات...
                    </p>
                  ) : dashboard.isError ? (
                    <div className="p-8 text-center text-sm text-destructive">
                      دریافت اطلاعات داشبورد ناموفق بود.{" "}
                      <Button
                        variant="link"
                        onClick={() => void dashboard.refetch()}
                      >
                        تلاش دوباره
                      </Button>
                    </div>
                  ) : (
                    filteredFiles.length === 0 && (
                      <p className="p-8 text-center text-sm text-muted-foreground">
                        {search.trim()
                          ? "فایلی با این نام در فایل‌های اخیر پیدا نشد."
                          : "هنوز فایلی بارگذاری نکرده‌اید."}
                      </p>
                    )
                  )}
                </div>
              </section>
            </div>

            <aside className="space-y-6">
              <section className="rounded-2xl border bg-card p-5 shadow-sm shadow-slate-200/30 dark:shadow-none">
                <div className="flex items-center justify-between">
                  <div>
                    <h2 className="font-bold">فضای ذخیره‌سازی</h2>
                    <p className="mt-1.5 text-xs text-muted-foreground">
                      وضعیت فضای ابری شما
                    </p>
                  </div>
                  <span className="rounded-xl bg-primary/10 p-2.5 text-primary">
                    <HardDrive className="size-5" />
                  </span>
                </div>
                <div
                  className="relative mx-auto my-7 flex size-40 items-center justify-center rounded-full"
                  style={{
                    background: `conic-gradient(var(--primary) 0 ${quotaPercentage}%, var(--muted) ${quotaPercentage}% 100%)`,
                  }}
                >
                  <div className="flex size-32 flex-col items-center justify-center rounded-full bg-card">
                    <span className="text-3xl font-bold">
                      {user?.quota_percentage == null
                        ? "—"
                        : `${new Intl.NumberFormat("fa-IR", { maximumFractionDigits: 2 }).format(quotaPercentage)}٪`}
                    </span>
                    <span className="mt-1 text-xs text-muted-foreground">
                      استفاده شده
                    </span>
                  </div>
                </div>
                <div className="flex justify-between text-xs">
                  <span className="text-muted-foreground">
                    فضای استفاده شده
                  </span>
                  <span className="font-bold">
                    {user?.quota_bytes != null
                      ? `${formatStorageSize(user.quota_bytes_used)} از ${formatStorageSize(user.quota_bytes)}`
                      : "سهمیه مشخص نشده است"}
                  </span>
                </div>
                <div className="mt-5 space-y-3 border-t pt-5">
                  <p className="text-xs text-muted-foreground">
                    فایل‌های فعال بر اساس نوع
                  </p>
                  {categories.map(({ key, label, dot }) => (
                    <div
                      key={label}
                      className="flex items-center justify-between text-xs"
                    >
                      <span className="flex items-center gap-2 text-muted-foreground">
                        <span className={cn("size-2.5 rounded-full", dot)} />
                        {label}
                      </span>
                      <span className="font-medium">
                        {dashboard.data
                          ? formatStorageSize(
                              dashboard.data.categories[key].size
                            )
                          : "—"}
                      </span>
                    </div>
                  ))}
                  <div className="flex items-center justify-between text-xs">
                    <span className="text-muted-foreground">سطل زباله</span>
                    <span className="font-medium">
                      {dashboard.data
                        ? formatStorageSize(dashboard.data.trash_size)
                        : "—"}
                    </span>
                  </div>
                </div>
              </section>
              <section className="rounded-2xl border border-primary/10 bg-primary/5 p-5">
                <div className="mb-4 flex size-10 items-center justify-center rounded-xl bg-card text-primary">
                  <ShieldCheck className="size-5" />
                </div>
                <h2 className="text-sm font-bold">با خیال راحت نگه دارید</h2>
                <p className="mt-2 text-xs leading-6 text-muted-foreground">
                  فایل‌های مهم شما در فضای شخصی‌تان، همیشه در دسترس خواهند بود.
                </p>
              </section>
            </aside>
          </div>
          <p className="mt-8 text-center text-xs text-muted-foreground">
            فایل کلاد · جایی برای همه چیزهای مهم شما
          </p>
        </main>
      </div>
    </div>
  )
}
