import NextTopLoader from "nextjs-toploader"

import { cn } from "@/lib/utils"

import { Toaster } from "@/components/ui/sonner"
import { ThemeProvider } from "@/components/theme-provider"
import { QueryProvider } from "@/components/query-provider"

import "./globals.css"
import { Metadata } from "next"

export const metadata: Metadata = {
  title: "فضای ذخیره سازی ابری",
  description: "فضای ذخیره سازی ابری مکانی مناسب برای ذخیره فایل های شما",
}

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode
}>) {
  return (
    <html
      lang="fa"
      dir="rtl"
      suppressHydrationWarning
      className={cn("antialiased")}
    >
      <body>
        <ThemeProvider>
          <QueryProvider>
            {children}
            <NextTopLoader
              color="var(--primary)"
              showSpinner={false}
              height={3}
            />
            <Toaster
              dir="rtl"
              richColors={true}
              closeButton={true}
              style={{ fontFamily: "Vazirmatn FD" }}
              theme="system"
              position="top-center"
            />
          </QueryProvider>
        </ThemeProvider>
      </body>
    </html>
  )
}
