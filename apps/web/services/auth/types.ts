export interface IApiResponse {
  success: boolean
  message: string
  data: null | IUser
}

export interface IUser {
  id: number
  name: string
  email: string
  quota_bytes: number | null
  quota_bytes_used: number
  quota_gb: string | null
  quota_used_gb: string
  quota_percentage: number | null
  email_verified_at: string | null
  deleted_at: string
  created_at: string
  updated_at: string
}
