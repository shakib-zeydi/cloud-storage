import Link from "next/link"

import {
  Monitor,
  Moon,
  Sun,
  UserRound,
  ChevronDown,
  PanelRightOpenIcon,
  PanelRightCloseIcon,
} from "lucide-react"

import { Menu } from "@base-ui/react/menu"
import { useQuery } from "@tanstack/react-query"
import { authenticationQuery } from "@/services/auth/queries"
import { cn } from "@/lib/utils"

import { Button } from "../ui/button"

interface IProps {
  sidebarOpen: boolean
  sidebarCollapsed: boolean
  themeMenuOpen: boolean
  setTheme: (theme: string) => void
  setSidebarOpen: (state: boolean) => void
  setSidebarCollapsed: (state: boolean) => void
  setThemeMenuOpen: (state: boolean) => void
}

function SidebarToggleIcon({ expanded }: { expanded: boolean }) {
  const iconClass =
    "absolute size-4 transition-all duration-300 motion-reduce:transition-none"

  return (
    <span className="relative block size-4" aria-hidden="true">
      <PanelRightOpenIcon
        className={cn(
          iconClass,
          expanded
            ? "scale-75 rotate-90 opacity-0"
            : "scale-100 rotate-0 opacity-100"
        )}
      />
      <PanelRightCloseIcon
        className={cn(
          iconClass,
          expanded
            ? "scale-100 rotate-0 opacity-100"
            : "scale-75 -rotate-90 opacity-0"
        )}
      />
    </span>
  )
}

export default function Header({
  sidebarOpen,
  sidebarCollapsed,
  themeMenuOpen,
  setTheme,
  setSidebarOpen,
  setSidebarCollapsed,
  setThemeMenuOpen,
}: IProps) {
  const { data } = useQuery(authenticationQuery.user())
  const user = data?.data
  return (
    <header className="sticky top-0 z-20 flex h-20 items-center justify-between gap-3 border-b bg-card/95 px-4 backdrop-blur sm:px-7 lg:px-10">
      <div className="flex min-w-0 items-center gap-3">
        <Button
          variant="ghost"
          size="icon-lg"
          className="shrink-0"
          aria-label="باز یا جمع کردن منو"
          aria-controls="dashboard-sidebar"
          onClick={() => {
            if (window.innerWidth < 1024) setSidebarOpen(!sidebarOpen)
            else setSidebarCollapsed(!sidebarCollapsed)
          }}
        >
          <span className="lg:hidden">
            <SidebarToggleIcon expanded={sidebarOpen} />
          </span>
          <span className="hidden lg:block">
            <SidebarToggleIcon expanded={!sidebarCollapsed} />
          </span>
        </Button>
        <div>
          <p className="text-sm font-bold">نمای کلی</p>
          <p className="mt-1 hidden text-xs text-muted-foreground sm:block">
            فضای شخصی شما، در یک نگاه
          </p>
        </div>
      </div>
      <div className="flex items-center gap-2 sm:gap-4">
        <div className="relative">
          <Button
            variant="ghost"
            size="icon-lg"
            aria-label="انتخاب پوسته"
            aria-expanded={themeMenuOpen}
            aria-controls="theme-menu"
            onClick={() => setThemeMenuOpen(!themeMenuOpen)}
          >
            <Sun className="size-4.75 dark:hidden" />
            <Moon className="hidden size-4.75 dark:block" />
          </Button>
          {themeMenuOpen && (
            <div
              id="theme-menu"
              className="absolute top-full left-0 z-50 mt-2 w-36 rounded-xl border bg-popover p-1 text-popover-foreground shadow-lg"
            >
              {[
                { value: "light", label: "روشن", icon: Sun },
                { value: "dark", label: "تیره", icon: Moon },
                { value: "system", label: "سیستم", icon: Monitor },
              ].map(({ value, label, icon: Icon }) => (
                <Button
                  key={value}
                  variant="ghost"
                  className="h-9 w-full justify-start gap-2"
                  onClick={() => {
                    setTheme(value)
                    setThemeMenuOpen(false)
                  }}
                >
                  <Icon />
                  {label}
                </Button>
              ))}
            </div>
          )}
        </div>
        <div className="h-8 w-px bg-border" />
        <Menu.Root>
          <Menu.Trigger className="flex max-w-48 items-center gap-2 rounded-xl p-1.5 text-start outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
              <UserRound className="size-5" />
            </span>
            <span className="hidden truncate text-sm font-bold sm:block">
              {user?.name}
            </span>
            <ChevronDown className="size-4 text-muted-foreground" />
          </Menu.Trigger>
          <Menu.Portal>
            <Menu.Positioner sideOffset={8} align="end" className="z-50">
              <Menu.Popup className="w-72 rounded-2xl border bg-popover p-2 text-popover-foreground shadow-xl outline-none">
                <div className="flex items-center gap-3 rounded-xl bg-muted/60 p-3">
                  <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <UserRound className="size-5" />
                  </span>
                  <div className="min-w-0">
                    <p className="truncate text-sm font-bold">{user?.name}</p>
                    <p
                      dir="ltr"
                      className="mt-1 truncate text-xs text-muted-foreground"
                    >
                      {user?.email}
                    </p>
                  </div>
                </div>
                <Menu.Item
                  render={<Link href="/user-profile" />}
                  className="mt-1 flex cursor-pointer items-center gap-2 rounded-xl px-3 py-3 text-sm outline-none data-highlighted:bg-muted"
                >
                  <UserRound className="size-4" /> پروفایل و ویرایش اطلاعات
                </Menu.Item>
              </Menu.Popup>
            </Menu.Positioner>
          </Menu.Portal>
        </Menu.Root>
      </div>
    </header>
  )
}
