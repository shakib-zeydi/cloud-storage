import { Vazirmatn } from "next/font/google"

import NextTopLoader from "nextjs-toploader"

import { cn } from "@/lib/utils"

import { Toaster } from "@/components/ui/sonner"
import { ThemeProvider } from "@/components/theme-provider"
import { QueryProvider } from "@/components/query-provider"

import "./globals.css"
import { Metadata } from "next"

const vazirMatn = Vazirmatn({
  subsets: ["arabic"],
  variable: "--font-vazirmatn",
  display: "swap",
})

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
      className={cn("antialiased", vazirMatn.variable)}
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
              style={{ fontFamily: "Vazirmatn" }}
              theme="system"
              position="top-center"
            />
          </QueryProvider>
        </ThemeProvider>
      </body>
    </html>
  )
}
