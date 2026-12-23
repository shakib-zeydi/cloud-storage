"use client"

import { useEffect, useRef, useState } from "react"
import { Dialog } from "@base-ui/react/dialog"
import Uppy from "@uppy/core"
import XHRUpload from "@uppy/xhr-upload"
import Dashboard from "@uppy/react/dashboard"
import { useUppyState } from "@uppy/react"
import faIR from "@uppy/locales/fa_IR"
import { CloudUpload, FolderOpen, X } from "lucide-react"
import { useQueryClient } from "@tanstack/react-query"
import { useTheme } from "next-themes"

import "@uppy/core/css/style.min.css"
import "@uppy/dashboard/css/style.min.css"
import { Button } from "@/components/ui/button"
import { api } from "@/lib/api-client"
import styles from "./upload-dialog.module.css"

function responseError(xhr: XMLHttpRequest): string {
  if (xhr.status === 413) return "حجم فایل از محدودیت بارگذاری سرور بیشتر است."
  try {
    const body = JSON.parse(xhr.responseText)
    const messages = Object.values(body.errors ?? {}).flat()
    if (typeof messages[0] === "string") return messages[0]
    if (typeof body.message === "string") return body.message
  } catch {}
  return "بارگذاری انجام نشد. دوباره تلاش کنید."
}

export default function UploadDialog({
  folder,
  files,
  csrfToken,
  onClose,
}: {
  folder: string | null
  files: File[]
  csrfToken: string
  onClose: () => void
}) {
  const queryClient = useQueryClient()
  const { resolvedTheme } = useTheme()
  const [open, setOpen] = useState(true)
  const disposal = useRef<ReturnType<typeof setTimeout> | null>(null)
  const [uppy] = useState(() => {
    const instance = new Uppy({
      locale: faIR,
      autoProceed: false,
      allowMultipleUploadBatches: true,
    }).use(XHRUpload, {
      endpoint: api.getUri({ url: "/files" }),
      fieldName: "file",
      allowedMetaFields: folder ? ["folder"] : [],
      withCredentials: true,
      limit: 1,
      headers: { Accept: "application/json", "X-XSRF-TOKEN": csrfToken },
      shouldRetry: () => false,
      onAfterResponse: (xhr) => {
        if (xhr.status < 200 || xhr.status >= 300)
          throw new Error(responseError(xhr))
      },
    })
    if (folder) instance.setMeta({ folder })
    if (files.length)
      instance.addFiles(
        files.map((file) => ({ name: file.name, type: file.type, data: file }))
      )
    instance.on("upload-success", () => {
      void queryClient.invalidateQueries({ queryKey: ["explorer"] })
      void queryClient.invalidateQueries({ queryKey: ["auth", "user"] })
      void queryClient.invalidateQueries({ queryKey: ["dashboard"] })
    })
    return instance
  })
  const uploading = useUppyState(
    uppy,
    (state) => Object.keys(state.currentUploads).length > 0
  )

  useEffect(() => {
    if (disposal.current) clearTimeout(disposal.current)
    return () => {
      disposal.current = setTimeout(() => uppy.destroy(), 0)
    }
  }, [uppy])

  return (
    <Dialog.Root
      open={open}
      onOpenChange={(open) => {
        if (!open && !uploading) setOpen(false)
      }}
      onOpenChangeComplete={(open) => {
        if (!open) onClose()
      }}
    >
      <Dialog.Portal>
        <Dialog.Backdrop
          className={`${styles.backdrop} fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-[2px]`}
        />
        <Dialog.Popup
          dir="rtl"
          className={`${styles.popup} fixed top-1/2 left-1/2 z-50 max-h-[min(90dvh,760px)] w-[calc(100%-2rem)] max-w-2xl -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-3xl border bg-card p-5 text-card-foreground shadow-2xl outline-none sm:p-7`}
        >
          <div className="mb-6 flex items-start justify-between gap-3">
            <div className="flex min-w-0 items-start gap-3.5">
              <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                <CloudUpload className="size-6" />
              </span>
              <div className="min-w-0 pt-0.5">
                <Dialog.Title className="text-base font-bold sm:text-lg">
                  بارگذاری فایل
                </Dialog.Title>
                <Dialog.Description className="mt-1.5 text-xs leading-6 text-muted-foreground sm:text-sm">
                  فایل‌های خود را انتخاب کنید و به فضای شخصی‌تان اضافه کنید.
                </Dialog.Description>
              </div>
            </div>
            <Button
              variant="ghost"
              size="icon"
              aria-label="بستن"
              disabled={uploading}
              onClick={() => setOpen(false)}
            >
              <X />
            </Button>
          </div>
          <div className="mb-4 flex min-w-0 items-center gap-2 text-xs text-muted-foreground">
            <FolderOpen className="size-4 shrink-0 text-primary" />
            <span>مقصد بارگذاری:</span>
            <span className="truncate rounded-lg bg-primary/10 px-2.5 py-1.5 font-semibold text-primary">
              {folder ?? "فضای اصلی"}
            </span>
          </div>
          <div className={styles.uploader}>
            <Dashboard
              uppy={uppy}
              width="100%"
              height={360}
              theme={resolvedTheme === "dark" ? "dark" : "light"}
              proudlyDisplayPoweredByUppy={false}
              hidePauseResumeButton
              note="می‌توانید چند فایل را هم‌زمان انتخاب کنید."
            />
          </div>
        </Dialog.Popup>
      </Dialog.Portal>
    </Dialog.Root>
  )
}
