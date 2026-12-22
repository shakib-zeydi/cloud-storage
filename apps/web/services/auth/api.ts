import { initializeCsrf, server } from "@/lib/api-client"
import type { RegisterSchema } from "@/schemas/auth"
import type { IApiResponse } from "./types"

export const authenticationAPI = {
  registerUser: async (values: RegisterSchema): Promise<IApiResponse> => {
    await initializeCsrf()
    const res = await server.post<IApiResponse>("/register", values)
    return res.data
  },
}
