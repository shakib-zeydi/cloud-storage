import { initializeCsrf, server } from "@/lib/api-client"
import type { LoginSchema, RegisterSchema } from "@/schemas/auth"
import type { IApiResponse } from "./types"

export const authenticationAPI = {
  loginUser: async (values: LoginSchema): Promise<IApiResponse> => {
    await initializeCsrf()
    const res = await server.post<IApiResponse>("/login", values)
    return res.data
  },
  registerUser: async (values: RegisterSchema): Promise<IApiResponse> => {
    await initializeCsrf()
    const res = await server.post<IApiResponse>("/register", values)
    return res.data
  },
}
