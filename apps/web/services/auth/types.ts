export interface IApiResponse {
  success: boolean
  message: string
  data: null | IUser
}

export interface IUser {
  id: number
  name: string
  email: string
  email_verified_at: string | null
  deleted_at: string
  created_at: string
  updated_at: string
}
