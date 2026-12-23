export { cn } from "cn"

export function formatStorageSize(bytes: number): string {
  const isGigabyte = bytes >= 1024 ** 3
  const size = bytes / (isGigabyte ? 1024 ** 3 : 1024 ** 2)
  const unit = isGigabyte ? "گیگابایت" : "مگابایت"

  return `${size.toFixed(2)} ${unit}`
}
