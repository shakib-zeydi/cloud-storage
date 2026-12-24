import axios from "axios"
import { api, initializeCsrf } from "@/lib/api-client"

export interface Entry {
  id: number
  name: string
  type: "file" | "folder"
  size: number | null
  mime_type: string | null
  extension: string | null
  updated_at: string
  folder?: string | null
}

export interface Pagination {
  current_page: number
  last_page: number
  total: number
  from: number | null
  to: number | null
}

interface List<T> {
  data: T[]
  meta: Pagination
}

export interface Folder {
  id: number
  name: string
}

export interface Explorer extends List<Entry> {
  folder: { name: string; parent: string | null } | null
}

const folderUrl = (name: string) => `/folders/${encodeURIComponent(name)}`

export const storageApi = {
  async explorer(folder: string | null, search: string, page: number) {
    const response = await api.get<{ data: Explorer }>(`/explorer`, {
      params: {
        folder: folder || undefined,
        search: search || undefined,
        page,
        per_page: 15,
      },
    })
    return response.data.data
  },
  async trash(page: number) {
    const response = await api.get<List<Omit<Entry, "type">>>(`/files/trash`, {
      params: { page, per_page: 15 },
    })
    return {
      ...response.data,
      data: response.data.data.map((file): Entry => ({
        ...file,
        type: "file",
      })),
    }
  },
  async folders(search: string, page: number) {
    const response = await api.get<{ data: List<Folder> }>(`/folders`, {
      params: { search: search || undefined, page, per_page: 15 },
    })
    return response.data.data
  },
  async createFolder(name: string, parent: string | null) {
    await initializeCsrf()
    const parentId = parent
      ? (await api.get<{ data: Folder }>(folderUrl(parent))).data.data.id
      : null
    await api.post(`/folders`, { name, parent_id: parentId })
  },
  async rename(entry: Entry, name: string) {
    await initializeCsrf()
    if (entry.type === "folder") await api.put(folderUrl(entry.name), { name })
    else await api.patch(`/files/${entry.id}`, { name })
  },
  async move(entry: Entry, destination: Folder | null) {
    await initializeCsrf()
    if (entry.type === "folder")
      await api.put(folderUrl(entry.name), {
        name: entry.name,
        parent_id: destination?.id ?? null,
      })
    else
      await api.patch(`/files/${entry.id}`, {
        folder: destination?.name ?? null,
      })
  },
  async remove(entry: Entry, permanent = false) {
    await initializeCsrf()
    if (entry.type === "folder") await api.delete(folderUrl(entry.name))
    else await api.delete(`/files/${entry.id}${permanent ? "/permanent" : ""}`)
  },
  async restore(entry: Entry) {
    await initializeCsrf()
    await api.post(`/files/${entry.id}/restore`)
  },
  async download(entry: Entry) {
    const response = await api.get<Blob>(`/files/${entry.id}/download`, {
      responseType: "blob",
    })
    const url = URL.createObjectURL(response.data)
    const link = document.createElement("a")
    link.href = url
    link.download = entry.name
    document.body.appendChild(link)
    link.click()
    link.remove()
    setTimeout(() => URL.revokeObjectURL(url), 1000)
  },
}

export function storageError(error: unknown): string {
  if (axios.isAxiosError(error)) {
    if (error.response?.status === 413)
      return "حجم فایل از محدودیت بارگذاری سرور بیشتر است."
    const data = error.response?.data
    if (data && !(data instanceof Blob)) {
      const messages = Object.values(data.errors ?? {}).flat()
      if (typeof messages[0] === "string") return messages[0]
      if (typeof data.message === "string" && data.message) return data.message
    }
    if (!error.response)
      return "ارتباط با سرور برقرار نشد. اتصال خود را بررسی کنید."
  }
  return "عملیات انجام نشد. دوباره تلاش کنید."
}
