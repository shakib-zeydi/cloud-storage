import { useQuery } from "@tanstack/react-query"
import Link from "next/link"
import { usePathname } from "next/navigation"

import {
  Cloud,
  FolderOpen,
  HardDrive,
  LayoutDashboard,
  Users,
  X,
} from "lucide-react"

import { cn, formatStorageSize } from "@/lib/utils"
import { authenticationQuery } from "@/services/auth/queries"

import { Button } from "@/components/ui/button"

interface IProps {
  sidebarOpen: boolean
  setSidebarOpen: (state: boolean) => void
  sidebarCollapsed: boolean
}

const navigation = [
  { label: "نمای کلی", icon: LayoutDashboard, href: "/dashboard" },
  { label: "فایل‌های من", icon: FolderOpen, href: "/files" },
  { label: "اشتراک‌گذاری شده", icon: Users },
]

export default function Sidebar({
  sidebarOpen,
  setSidebarOpen,
  sidebarCollapsed,
}: IProps) {
  const { data } = useQuery(authenticationQuery.user())
  const user = data?.data
  const pathname = usePathname()

  return (
    <>
      {sidebarOpen && (
        <button
          aria-label="بستن منو"
          className="fixed inset-0 z-30 bg-slate-950/45 lg:hidden"
          onClick={() => setSidebarOpen(false)}
        />
      )}

      <aside
        id="dashboard-sidebar"
        className={cn(
          "fixed inset-y-0 right-0 z-40 flex w-64 flex-col border-l bg-card transition-all duration-300 lg:translate-x-0",
          sidebarOpen ? "translate-x-0" : "translate-x-full",
          sidebarCollapsed && "lg:w-20"
        )}
      >
        <div
          className={cn(
            "flex h-20 items-center gap-3 border-b px-6",
            sidebarCollapsed && "lg:justify-center lg:px-2"
          )}
        >
          <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-lg shadow-primary/20">
            <Cloud className="size-6" />
          </span>
          <div className={cn("min-w-0", sidebarCollapsed && "lg:hidden")}>
            <div className="font-bold">فایل کلاد</div>
            <div className="mt-0.5 text-[11px] text-muted-foreground">
              همیشه همراه شما
            </div>
          </div>
          <Button
            variant="ghost"
            size="icon"
            className="mr-auto lg:hidden"
            onClick={() => setSidebarOpen(false)}
            aria-label="بستن منو"
          >
            <X />
          </Button>
        </div>
        <div
          className={cn(
            "flex flex-1 flex-col overflow-y-auto px-3 py-7",
            sidebarCollapsed && "lg:overflow-visible"
          )}
        >
          <p
            className={cn(
              "px-4 pb-3 text-[11px] font-semibold text-muted-foreground",
              sidebarCollapsed && "lg:hidden"
            )}
          >
            فضای کاری
          </p>
          <nav aria-label="منوی اصلی" className="space-y-1">
            {navigation.map(({ label, icon: Icon, href }) => {
              const active = href === pathname
              const content = (
                <>
                  <Icon className="size-4.5 shrink-0" />
                  <span className={cn(sidebarCollapsed && "lg:hidden")}>
                    {label}
                  </span>
                  {!href && (
                    <span
                      className={cn(
                        "mr-auto text-[10px]",
                        sidebarCollapsed && "lg:hidden"
                      )}
                    >
                      به‌زودی
                    </span>
                  )}
                  {sidebarCollapsed && (
                    <span
                      aria-hidden="true"
                      className="pointer-events-none absolute top-1/2 right-full z-50 mr-5 hidden -translate-y-1/2 rounded-lg border bg-popover px-3 py-2 text-xs font-medium whitespace-nowrap text-popover-foreground opacity-0 shadow-md transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100 lg:block"
                    >
                      {label}
                    </span>
                  )}
                </>
              )
              const className = cn(
                "group relative flex h-11 items-center gap-3 rounded-xl px-4 text-sm font-medium outline-none focus-visible:ring-2 focus-visible:ring-ring",
                active
                  ? "bg-primary/10 text-primary"
                  : "text-muted-foreground/70",
                href && !active && "hover:bg-muted hover:text-foreground",
                sidebarCollapsed && "lg:justify-center lg:px-0"
              )
              return href ? (
                <Link
                  key={label}
                  href={href}
                  aria-label={label}
                  aria-current={active ? "page" : undefined}
                  onClick={() => setSidebarOpen(false)}
                  className={className}
                >
                  {content}
                </Link>
              ) : (
                <div
                  key={label}
                  aria-label={label}
                  tabIndex={sidebarCollapsed ? 0 : undefined}
                  className={className}
                >
                  {content}
                </div>
              )
            })}
          </nav>
          <div
            className={cn(
              "mt-auto rounded-2xl bg-primary/5 p-4",
              sidebarCollapsed && "lg:hidden"
            )}
          >
            <div className="mb-3 flex items-center gap-2 text-sm font-bold">
              <HardDrive className="size-4 text-primary" /> فضای ذخیره‌سازی
            </div>
            <div
              className="h-1.5 overflow-hidden rounded-full bg-primary/10"
              role="progressbar"
              aria-label="فضای مصرف‌شده"
              aria-valuemin={0}
              aria-valuemax={100}
              aria-valuenow={user?.quota_percentage ?? undefined}
            >
              <div
                className="h-full rounded-full bg-primary"
                style={{ width: `${user?.quota_percentage ?? 0}%` }}
              />
            </div>
            <p className="mt-3 text-xs leading-6 text-muted-foreground">
              {user?.quota_bytes != null
                ? `${formatStorageSize(user.quota_bytes_used)} از ${formatStorageSize(user.quota_bytes)} فضای شما استفاده شده است.`
                : "سهمیه فضای ذخیره‌سازی مشخص نشده است."}
            </p>
          </div>
        </div>
      </aside>
    </>
  )
}
