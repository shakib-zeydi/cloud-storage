import { api, initializeCsrf, server } from "@/lib/api-client"
import type {
  ForgotPasswordSchema,
  LoginSchema,
  RegisterSchema,
  ResetPasswordSchema,
} from "@/schemas/auth"
import type { IApiResponse } from "./types"

export interface UpdateProfileValues {
  name: string
  email: string
  password?: string
  password_confirmation?: string
  current_password?: string
}

export const authenticationAPI = {
  updateProfile: async (values: UpdateProfileValues): Promise<IApiResponse> => {
    await initializeCsrf()
    const res = await api.put<IApiResponse>("/user", values)
    return res.data
  },
  resendVerification: async (): Promise<IApiResponse> => {
    await initializeCsrf()
    const res = await server.post<IApiResponse>(
      "/email/verification-notification"
    )
    return res.data
  },
  forgotPassword: async (
    values: ForgotPasswordSchema
  ): Promise<IApiResponse> => {
    await initializeCsrf()
    const res = await server.post<IApiResponse>("/forgot-password", values)
    return res.data
  },

  resetPassword: async (
    values: ResetPasswordSchema & { token: string }
  ): Promise<IApiResponse> => {
    await initializeCsrf()
    const res = await server.post<IApiResponse>("/reset-password", values)
    return res.data
  },
  loginUser: async (values: LoginSchema): Promise<IApiResponse> => {
    await initializeCsrf()
    const res = await server.post<IApiResponse>("/login", values)
    return res.data
  },

  logoutUser: async (): Promise<IApiResponse> => {
    await initializeCsrf()
    const res = await server.post<IApiResponse>("/logout")
    return res.data
  },

  registerUser: async (values: RegisterSchema): Promise<IApiResponse> => {
    await initializeCsrf()
    const res = await server.post<IApiResponse>("/register", values)
    return res.data
  },

  getUser: async (): Promise<IApiResponse> => {
    const res = await api.get<IApiResponse>("/user", { timeout: 10000 })
    return res.data
  },
}
