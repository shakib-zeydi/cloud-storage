"use client"

import { Suspense, useEffect, useState } from "react"
import { useTheme } from "next-themes"
import { useRouter, useSearchParams } from "next/navigation"
import { useQuery, useQueryClient } from "@tanstack/react-query"
import { Dialog } from "@base-ui/react/dialog"
import { Menu } from "@base-ui/react/menu"
import { toast } from "sonner"
import {
  ArrowRight,
  ChevronLeft,
  Download,
  File,
  FileAudio,
  FileImage,
  FileText,
  FileVideo,
  Folder,
  FolderInput,
  FolderPlus,
  HardDrive,
  LoaderCircle,
  MoreVertical,
  Pencil,
  RotateCcw,
  Search,
  Trash2,
  Upload,
  X,
} from "lucide-react"

import Header from "@/components/dashboard/header"
import Sidebar from "@/components/dashboard/sidebar"
import UploadDialog from "@/components/dashboard/upload-dialog"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { cn, formatStorageSize } from "@/lib/utils"
import { initializeCsrf } from "@/lib/api-client"
import { authenticationQuery } from "@/services/auth/queries"
import {
  storageApi,
  storageError,
  type Entry,
  type Folder as Destination,
  type Pagination,
} from "@/services/storage/api"

type Action =
  | { kind: "create" }
  | { kind: "rename" | "move" | "delete" | "permanent"; entry: Entry }

function useDebouncedValue(value: string) {
  const [debounced, setDebounced] = useState(value)
  useEffect(() => {
    const timer = setTimeout(() => setDebounced(value), 300)
    return () => clearTimeout(timer)
  }, [value])
  return debounced
}

function EntryIcon({ entry }: { entry: Entry }) {
  const Icon =
    entry.type === "folder"
      ? Folder
      : entry.mime_type?.startsWith("image/")
        ? FileImage
        : entry.mime_type?.startsWith("video/")
          ? FileVideo
          : entry.mime_type?.startsWith("audio/")
            ? FileAudio
            : entry.mime_type?.includes("text") || entry.extension === "pdf"
              ? FileText
              : File
  return (
    <span
      className={cn(
        "flex size-11 shrink-0 items-center justify-center rounded-2xl",
        entry.type === "folder"
          ? "bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400"
          : "bg-primary/10 text-primary"
      )}
    >
      <Icon className="size-5" />
    </span>
  )
}

function Pages({
  meta,
  page,
  setPage,
}: {
  meta: Pagination
  page: number
  setPage: (page: number) => void
}) {
  if (meta.last_page <= 1 && page <= 1) return null
  return (
    <div className="flex flex-wrap items-center justify-between gap-3 border-t px-5 py-4 text-xs text-muted-foreground">
      <span>
        {meta.total.toLocaleString("fa-IR")} مورد · صفحه{" "}
        {page.toLocaleString("fa-IR")} از{" "}
        {meta.last_page.toLocaleString("fa-IR")}
      </span>
      <div className="flex gap-2">
        <Button
          variant="outline"
          size="sm"
          disabled={page <= 1}
          onClick={() => setPage(page - 1)}
        >
          قبلی
        </Button>
        <Button
          variant="outline"
          size="sm"
          disabled={page >= meta.last_page}
          onClick={() => setPage(page + 1)}
        >
          بعدی
        </Button>
      </div>
    </div>
  )
}

function ActionDialog({
  action,
  busy,
  onClose,
  onSubmit,
}: {
  action: Action
  busy: boolean
  onClose: () => void
  onSubmit: (value?: string | Destination | null) => void
}) {
  const [name, setName] = useState(
    action.kind === "rename" ? action.entry.name : ""
  )
  const [search, setSearch] = useState("")
  const debouncedSearch = useDebouncedValue(search)
  const [page, setPage] = useState(1)
  const [destination, setDestination] = useState<Destination | null>(null)
  const folders = useQuery({
    queryKey: ["storage-folders", debouncedSearch, page],
    queryFn: () => storageApi.folders(debouncedSearch, page),
    enabled: action.kind === "move",
  })
  const title =
    action.kind === "create"
      ? "پوشه جدید"
      : action.kind === "rename"
        ? "تغییر نام"
        : action.kind === "move"
          ? "انتقال به پوشه"
          : action.kind === "permanent"
            ? "حذف همیشگی فایل"
            : action.entry.type === "folder"
              ? "حذف پوشه"
              : "انتقال به سطل زباله"
  const folderName =
    action.kind === "create" ||
    (action.kind === "rename" && action.entry.type === "folder")
  return (
    <Dialog.Root
      open
      onOpenChange={(open) => {
        if (!open && !busy) onClose()
      }}
    >
      <Dialog.Portal>
        <Dialog.Backdrop className="fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-[2px]" />
        <Dialog.Popup
          className="fixed top-1/2 left-1/2 z-50 max-h-[85vh] w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-3xl border bg-card p-6 text-card-foreground shadow-2xl outline-none"
          dir="rtl"
        >
          <div className="flex items-start justify-between gap-4">
            <div>
              <Dialog.Title className="text-lg font-bold">{title}</Dialog.Title>
              <Dialog.Description className="mt-2 text-sm leading-6 text-muted-foreground">
                {action.kind === "create"
                  ? "یک نام برای پوشه انتخاب کنید."
                  : action.kind === "rename"
                    ? `نام جدید «${action.entry.name}» را وارد کنید.`
                    : action.kind === "move"
                      ? `مقصد «${action.entry.name}» را انتخاب کنید.`
                      : action.kind === "permanent"
                        ? `«${action.entry.name}» برای همیشه پاک می‌شود و امکان بازیابی ندارد.`
                        : action.entry.type === "folder"
                          ? "فقط پوشه‌های خالی قابل حذف هستند؛ فایل‌های داخل سطل زباله نیز مانع حذف پوشه می‌شوند."
                          : `«${action.entry.name}» به سطل زباله منتقل می‌شود و تا حذف همیشگی، فضا را اشغال می‌کند.`}
              </Dialog.Description>
            </div>
            <Button
              variant="ghost"
              size="icon"
              aria-label="بستن"
              disabled={busy}
              onClick={onClose}
            >
              <X />
            </Button>
          </div>
          <form
            onSubmit={(event) => {
              event.preventDefault()
              onSubmit(
                action.kind === "move"
                  ? destination
                  : action.kind === "create" || action.kind === "rename"
                    ? name.trim()
                    : undefined
              )
            }}
          >
            {(action.kind === "create" || action.kind === "rename") && (
              <div className="mt-5">
                <label
                  htmlFor="entry-name"
                  className="mb-2 block text-sm font-medium"
                >
                  نام {folderName ? "پوشه" : "فایل"}
                </label>
                <Input
                  id="entry-name"
                  autoFocus
                  maxLength={255}
                  value={name}
                  onChange={(event) => setName(event.target.value)}
                  required
                />
                {folderName && (
                  <p className="mt-2 text-xs leading-6 text-muted-foreground">
                    فقط حروف و خط تیره بین کلمات مجاز است؛ نام پوشه باید یکتا
                    باشد.
                  </p>
                )}
              </div>
            )}
            {action.kind === "move" && (
              <div className="mt-5">
                <label
                  htmlFor="folder-search"
                  className="mb-2 block text-sm font-medium"
                >
                  جست‌وجوی پوشه مقصد
                </label>
                <Input
                  id="folder-search"
                  placeholder="نام پوشه را جست‌وجو کنید"
                  value={search}
                  onChange={(event) => {
                    setSearch(event.target.value)
                    setPage(1)
                  }}
                />
                <div className="mt-3 max-h-56 overflow-y-auto rounded-xl border p-1">
                  <button
                    type="button"
                    onClick={() => setDestination(null)}
                    className={cn(
                      "flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-right text-sm hover:bg-muted",
                      destination === null && "bg-primary/10 text-primary"
                    )}
                  >
                    <HardDrive className="size-4" /> فضای اصلی
                  </button>
                  {folders.isPending ? (
                    <p className="p-3 text-xs text-muted-foreground">
                      در حال دریافت پوشه‌ها...
                    </p>
                  ) : folders.isError ? (
                    <p className="p-3 text-xs text-destructive">
                      {storageError(folders.error)}
                    </p>
                  ) : (
                    folders.data?.data.map((folder) => (
                      <button
                        key={folder.id}
                        type="button"
                        disabled={
                          action.entry.type === "folder" &&
                          action.entry.id === folder.id
                        }
                        onClick={() => setDestination(folder)}
                        className={cn(
                          "flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-right text-sm hover:bg-muted disabled:opacity-40",
                          destination?.id === folder.id &&
                            "bg-primary/10 text-primary"
                        )}
                      >
                        <Folder className="size-4" />
                        {folder.name}
                      </button>
                    ))
                  )}
                </div>
                {folders.data && (
                  <Pages
                    meta={folders.data.meta}
                    page={page}
                    setPage={setPage}
                  />
                )}
                <p className="mt-2 text-xs text-muted-foreground">
                  مقصد انتخاب‌شده: {destination?.name ?? "فضای اصلی"}
                </p>
              </div>
            )}
            <div className="mt-6 flex justify-end gap-2">
              <Button
                type="button"
                variant="outline"
                disabled={busy}
                onClick={onClose}
              >
                انصراف
              </Button>
              <Button
                type="submit"
                variant={
                  action.kind === "delete" || action.kind === "permanent"
                    ? "destructive"
                    : "default"
                }
                disabled={
                  busy ||
                  ((action.kind === "create" || action.kind === "rename") &&
                    !name.trim())
                }
              >
                {busy && <LoaderCircle className="animate-spin" />}
                {action.kind === "delete" || action.kind === "permanent"
                  ? "حذف"
                  : action.kind === "move"
                    ? "انتقال"
                    : "ذخیره"}
              </Button>
            </div>
          </form>
        </Dialog.Popup>
      </Dialog.Portal>
    </Dialog.Root>
  )
}

function FileManager() {
  const router = useRouter()
  const params = useSearchParams()
  const folder = params.get("folder") || null
  const inTrash = params.get("view") === "trash"
  const queryClient = useQueryClient()
  const { data: auth } = useQuery(authenticationQuery.user())
  const [sidebarOpen, setSidebarOpen] = useState(false)
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false)
  const [themeMenuOpen, setThemeMenuOpen] = useState(false)
  const { setTheme } = useTheme()
  const [search, setSearch] = useState("")
  const debouncedSearch = useDebouncedValue(search)
  const [page, setPage] = useState(1)
  const [action, setAction] = useState<Action | null>(null)
  const [busy, setBusy] = useState(false)
  const [upload, setUpload] = useState<{
    folder: string | null
    files: File[]
    csrfToken: string
  } | null>(null)
  const [dragging, setDragging] = useState(false)
  const query = useQuery({
    queryKey: ["explorer", folder, debouncedSearch, page],
    queryFn: () => storageApi.explorer(folder, debouncedSearch, page),
    enabled: !inTrash,
  })
  const trash = useQuery({
    queryKey: ["storage-trash", page],
    queryFn: () => storageApi.trash(page),
    enabled: inTrash,
  })
  const listing = inTrash ? trash : query
  const user = auth?.data

  function navigate(target: string | null, trashView = false) {
    setSearch("")
    setPage(1)
    router.push(
      trashView
        ? "/files?view=trash"
        : target
          ? `/files?folder=${encodeURIComponent(target)}`
          : "/files"
    )
  }
  async function refresh() {
    await Promise.all([
      queryClient.invalidateQueries({ queryKey: ["explorer"] }),
      queryClient.invalidateQueries({ queryKey: ["storage-trash"] }),
      queryClient.invalidateQueries({ queryKey: ["storage-folders"] }),
      queryClient.invalidateQueries({ queryKey: ["auth", "user"] }),
      queryClient.invalidateQueries({ queryKey: ["dashboard"] }),
    ])
  }
  async function submit(value?: string | Destination | null) {
    if (!action) return
    setBusy(true)
    try {
      if (action.kind === "create")
        await storageApi.createFolder(value as string, folder)
      else if (action.kind === "rename")
        await storageApi.rename(action.entry, value as string)
      else if (action.kind === "move")
        await storageApi.move(action.entry, value as Destination | null)
      else await storageApi.remove(action.entry, action.kind === "permanent")
      toast.success(
        action.kind === "create"
          ? "پوشه ساخته شد."
          : action.kind === "rename"
            ? "نام تغییر کرد."
            : action.kind === "move"
              ? "انتقال انجام شد."
              : action.kind === "permanent"
                ? "فایل برای همیشه حذف شد."
                : action.entry.type === "folder"
                  ? "پوشه حذف شد."
                  : "فایل به سطل زباله منتقل شد."
      )
      setAction(null)
      await refresh()
    } catch (error) {
      toast.error(storageError(error))
    } finally {
      setBusy(false)
    }
  }
  async function restore(entry: Entry) {
    setBusy(true)
    try {
      await storageApi.restore(entry)
      toast.success("فایل بازیابی شد.")
      await refresh()
    } catch (error) {
      toast.error(storageError(error))
    } finally {
      setBusy(false)
    }
  }
  async function openUpload(files: File[] = []) {
    if (busy) return
    setBusy(true)
    try {
      await initializeCsrf()
      const token = document.cookie
        .split("; ")
        .find((cookie) => cookie.startsWith("XSRF-TOKEN="))
        ?.slice("XSRF-TOKEN=".length)
      if (!token)
        throw new Error(
          "توکن امنیتی دریافت نشد؛ تنظیمات نشست و دامنه را بررسی کنید."
        )
      setUpload({ folder, files, csrfToken: decodeURIComponent(token) })
    } catch (error) {
      toast.error(
        error instanceof Error && !("isAxiosError" in error)
          ? error.message
          : storageError(error)
      )
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="min-h-screen bg-background" dir="rtl">
      <Sidebar
        sidebarOpen={sidebarOpen}
        setSidebarOpen={setSidebarOpen}
        sidebarCollapsed={sidebarCollapsed}
      />
      <div
        className={cn(
          "min-h-screen transition-all duration-300",
          sidebarCollapsed ? "lg:mr-20" : "lg:mr-64"
        )}
      >
        <Header
          title="فایل‌های من"
          subtitle="همه چیز در فضای شخصی شما"
          sidebarOpen={sidebarOpen}
          sidebarCollapsed={sidebarCollapsed}
          themeMenuOpen={themeMenuOpen}
          setTheme={setTheme}
          setSidebarOpen={setSidebarOpen}
          setSidebarCollapsed={setSidebarCollapsed}
          setThemeMenuOpen={setThemeMenuOpen}
        />
        <main
          className="mx-auto max-w-7xl px-4 py-7 sm:px-7 lg:px-10 lg:py-10"
          onDragOver={(event) => {
            if (!inTrash && event.dataTransfer.types.includes("Files")) {
              event.preventDefault()
              setDragging(true)
            }
          }}
          onDragLeave={(event) => {
            if (
              !event.currentTarget.contains(event.relatedTarget as Node | null)
            )
              setDragging(false)
          }}
          onDrop={(event) => {
            event.preventDefault()
            setDragging(false)
            if (!inTrash && event.dataTransfer.files.length)
              void openUpload(Array.from(event.dataTransfer.files))
          }}
        >
          <div className="mb-7 flex flex-wrap items-end justify-between gap-5">
            <div>
              <p className="mb-2 text-xs font-semibold text-primary">
                فضای کاری شما
              </p>
              <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                {inTrash ? "سطل زباله" : "فایل‌های من"}
              </h1>
              <p className="mt-2 text-sm leading-6 text-muted-foreground">
                {inTrash
                  ? "فایل‌ها را بازیابی کنید یا برای آزاد شدن فضا برای همیشه حذف کنید."
                  : "فایل‌ها و پوشه‌هایتان را ساده و مرتب کنار هم نگه دارید."}
              </p>
            </div>
            {!inTrash && (
              <div className="flex flex-wrap gap-2">
                <Button
                  className="h-10 rounded-xl px-4"
                  variant="outline"
                  disabled={busy}
                  onClick={() => setAction({ kind: "create" })}
                >
                  <FolderPlus /> پوشه جدید
                </Button>
                <Button
                  className="h-10 rounded-xl px-4"
                  disabled={busy}
                  onClick={() => void openUpload()}
                >
                  <Upload className="size-4" /> بارگذاری فایل
                </Button>
              </div>
            )}
          </div>
          <div className="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card p-3">
            <div className="flex items-center gap-1">
              <Button
                variant={!inTrash ? "secondary" : "ghost"}
                className="rounded-xl"
                onClick={() => navigate(null)}
              >
                <Folder className="size-4" /> فایل‌ها
              </Button>
              <Button
                variant={inTrash ? "secondary" : "ghost"}
                className="rounded-xl"
                onClick={() => navigate(null, true)}
              >
                <Trash2 className="size-4" /> سطل زباله
              </Button>
            </div>
            {user?.quota_bytes != null && (
              <div className="flex items-center gap-2 px-2 text-xs text-muted-foreground">
                <HardDrive className="size-4 text-primary" />
                <span>
                  {formatStorageSize(user.quota_bytes_used)} از{" "}
                  {formatStorageSize(user.quota_bytes)} مصرف شده
                </span>
              </div>
            )}
          </div>
          <section
            className={cn(
              "overflow-hidden rounded-3xl border bg-card shadow-sm",
              dragging && "ring-2 ring-primary ring-offset-4"
            )}
            aria-label={inTrash ? "فایل‌های سطل زباله" : "محتوای پوشه"}
          >
            <div className="flex flex-wrap items-center justify-between gap-4 border-b p-5">
              <div className="flex min-w-0 flex-wrap items-center gap-2 text-sm">
                <button
                  className="font-semibold text-primary hover:underline"
                  onClick={() => navigate(null)}
                >
                  فضای اصلی
                </button>
                {!inTrash && folder && (
                  <>
                    <ChevronLeft className="size-4 text-muted-foreground" />
                    {query.data?.folder?.parent && (
                      <>
                        <span className="text-muted-foreground">…</span>
                        <ChevronLeft className="size-4 text-muted-foreground" />
                        <button
                          className="max-w-32 truncate text-primary hover:underline"
                          onClick={() =>
                            navigate(query.data?.folder?.parent ?? null)
                          }
                        >
                          {query.data.folder.parent}
                        </button>
                        <ChevronLeft className="size-4 text-muted-foreground" />
                      </>
                    )}
                    <span className="max-w-44 truncate font-medium">
                      {folder}
                    </span>
                    <Button
                      variant="ghost"
                      size="icon-sm"
                      aria-label="بازگشت به پوشه والد"
                      onClick={() =>
                        navigate(query.data?.folder?.parent ?? null)
                      }
                      disabled={!query.data}
                    >
                      <ArrowRight />
                    </Button>
                  </>
                )}
                {inTrash && (
                  <>
                    <ChevronLeft className="size-4 text-muted-foreground" />
                    <span>سطل زباله</span>
                  </>
                )}
              </div>
              {!inTrash && (
                <div className="relative w-full sm:w-64">
                  <Search className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground" />
                  <Input
                    aria-label="جست‌وجو در پوشه فعلی"
                    placeholder="جست‌وجو در این پوشه..."
                    value={search}
                    onChange={(event) => {
                      setSearch(event.target.value)
                      setPage(1)
                    }}
                    className="h-10 rounded-xl pr-9"
                  />
                </div>
              )}
            </div>
            {dragging && !inTrash && (
              <div className="bg-primary/10 p-4 text-center text-sm font-medium text-primary">
                فایل‌ها را اینجا رها کنید
              </div>
            )}
            {listing.isPending ? (
              <div className="flex min-h-64 items-center justify-center gap-2 text-sm text-muted-foreground">
                <LoaderCircle className="size-5 animate-spin" /> در حال دریافت
                محتوا...
              </div>
            ) : listing.isError ? (
              <div className="flex min-h-64 flex-col items-center justify-center gap-3 p-6 text-center">
                <p className="text-sm text-destructive">
                  {storageError(listing.error)}
                </p>
                <Button
                  variant="outline"
                  onClick={() => void listing.refetch()}
                >
                  تلاش دوباره
                </Button>
              </div>
            ) : listing.data?.data.length === 0 ? (
              <div className="flex min-h-64 flex-col items-center justify-center p-6 text-center">
                <span className="mb-4 rounded-2xl bg-muted p-4 text-muted-foreground">
                  {inTrash ? <Trash2 /> : <Folder />}
                </span>
                <p className="font-bold">
                  {page > 1
                    ? "موردی در این صفحه نیست"
                    : inTrash
                      ? "سطل زباله خالی است"
                      : search
                        ? "نتیجه‌ای پیدا نشد"
                        : "این پوشه هنوز خالی است"}
                </p>
                <p className="mt-2 text-sm text-muted-foreground">
                  {page > 1
                    ? "به صفحه قبل بازگردید."
                    : inTrash
                      ? "فایل‌های حذف‌شده اینجا نمایش داده می‌شوند."
                      : search
                        ? "عبارت دیگری را امتحان کنید."
                        : "یک پوشه بسازید یا فایل‌هایتان را بارگذاری کنید."}
                </p>
              </div>
            ) : (
              <div className="divide-y">
                {listing.data?.data.map((entry) => (
                  <div
                    key={`${entry.type}-${entry.id}`}
                    className="flex items-center gap-3 px-4 py-3.5 transition-colors hover:bg-muted/40 sm:px-5"
                  >
                    <EntryIcon entry={entry} />
                    <div className="min-w-0 flex-1">
                      {entry.type === "folder" && !inTrash ? (
                        <button
                          className="block max-w-full truncate text-right text-sm font-semibold hover:text-primary hover:underline"
                          onClick={() => navigate(entry.name)}
                        >
                          {entry.name}
                        </button>
                      ) : (
                        <p
                          className="truncate text-sm font-semibold"
                          title={entry.name}
                        >
                          {entry.name}
                        </p>
                      )}
                      <p className="mt-1 text-xs text-muted-foreground">
                        {entry.type === "folder"
                          ? "پوشه"
                          : formatStorageSize(Number(entry.size ?? 0))}
                        {entry.updated_at &&
                          ` · ${new Intl.DateTimeFormat("fa-IR", { dateStyle: "medium" }).format(new Date(entry.updated_at))}`}
                        {inTrash && entry.folder && ` · ${entry.folder}`}
                      </p>
                    </div>
                    {inTrash ? (
                      <Button
                        variant="ghost"
                        size="sm"
                        disabled={busy}
                        onClick={() => void restore(entry)}
                      >
                        <RotateCcw />{" "}
                        <span className="hidden sm:inline">بازیابی</span>
                      </Button>
                    ) : (
                      entry.type === "file" && (
                        <Button
                          variant="ghost"
                          size="icon"
                          aria-label={`دانلود ${entry.name}`}
                          disabled={busy}
                          onClick={() => {
                            void storageApi
                              .download(entry)
                              .catch((error) =>
                                toast.error(storageError(error))
                              )
                          }}
                        >
                          <Download />
                        </Button>
                      )
                    )}
                    <Menu.Root>
                      <Menu.Trigger
                        aria-label={`عملیات ${entry.name}`}
                        disabled={busy}
                        className="rounded-lg p-2 outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50"
                      >
                        <MoreVertical className="size-5" />
                      </Menu.Trigger>
                      <Menu.Portal>
                        <Menu.Positioner
                          sideOffset={5}
                          align="end"
                          className="z-30"
                        >
                          <Menu.Popup className="w-44 rounded-xl border bg-popover p-1 text-popover-foreground shadow-xl outline-none">
                            {!inTrash && (
                              <>
                                <Menu.Item
                                  onClick={() =>
                                    setAction({ kind: "rename", entry })
                                  }
                                  className="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2.5 text-sm outline-none data-highlighted:bg-muted"
                                >
                                  <Pencil className="size-4" /> تغییر نام
                                </Menu.Item>
                                <Menu.Item
                                  onClick={() =>
                                    setAction({ kind: "move", entry })
                                  }
                                  className="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2.5 text-sm outline-none data-highlighted:bg-muted"
                                >
                                  <FolderInput className="size-4" /> انتقال
                                </Menu.Item>
                              </>
                            )}
                            <Menu.Item
                              onClick={() =>
                                setAction({
                                  kind: inTrash ? "permanent" : "delete",
                                  entry,
                                })
                              }
                              className="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2.5 text-sm text-destructive outline-none data-highlighted:bg-muted"
                            >
                              <Trash2 className="size-4" />
                              {inTrash ? "حذف همیشگی" : "حذف"}
                            </Menu.Item>
                          </Menu.Popup>
                        </Menu.Positioner>
                      </Menu.Portal>
                    </Menu.Root>
                  </div>
                ))}
              </div>
            )}
            {listing.data && (
              <Pages meta={listing.data.meta} page={page} setPage={setPage} />
            )}
          </section>
          <p className="mt-4 text-center text-xs text-muted-foreground">
            {!inTrash &&
              "برای بارگذاری، می‌توانید فایل‌ها را داخل صفحه بکشید و رها کنید."}
          </p>
        </main>
      </div>
      {action && (
        <ActionDialog
          key={`${action.kind}-${"entry" in action ? action.entry.id : "new"}`}
          action={action}
          busy={busy}
          onClose={() => setAction(null)}
          onSubmit={(value) => void submit(value)}
        />
      )}
      {upload && <UploadDialog {...upload} onClose={() => setUpload(null)} />}
    </div>
  )
}

export default function FilesPage() {
  return (
    <Suspense
      fallback={
        <div className="p-8 text-sm text-muted-foreground">
          در حال آماده‌سازی فایل‌ها...
        </div>
      }
    >
      <FileManager />
    </Suspense>
  )
}
