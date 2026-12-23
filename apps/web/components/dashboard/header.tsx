import { Cloud, Menu, Monitor, Moon, Sun } from "lucide-react"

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

export default function Header({
  sidebarOpen,
  sidebarCollapsed,
  themeMenuOpen,
  setTheme,
  setSidebarOpen,
  setSidebarCollapsed,
  setThemeMenuOpen,
}: IProps) {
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
          <Menu />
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
        <div className="flex items-center gap-2.5">
          <span className="flex size-10 items-center justify-center rounded-full bg-primary/10 text-primary">
            <Cloud className="size-5" />
          </span>
          <div className="hidden sm:block">
            <p className="text-xs font-bold">فضای شخصی</p>
            <p className="mt-1 text-[11px] text-muted-foreground">
              حساب کاربری
            </p>
          </div>
        </div>
      </div>
    </header>
  )
}
