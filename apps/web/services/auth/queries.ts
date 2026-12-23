import { mutationOptions, queryOptions } from "@tanstack/react-query"
import { authenticationAPI } from "./api"

export const authenticationMutation = {
  updateProfile: () =>
    mutationOptions({ mutationFn: authenticationAPI.updateProfile }),
  resendVerification: () =>
    mutationOptions({ mutationFn: authenticationAPI.resendVerification }),
  forgotPassword: () =>
    mutationOptions({ mutationFn: authenticationAPI.forgotPassword }),
  resetPassword: () =>
    mutationOptions({ mutationFn: authenticationAPI.resetPassword }),
  login: () =>
    mutationOptions({
      mutationFn: authenticationAPI.loginUser,
    }),
  logout: () =>
    mutationOptions({ mutationFn: authenticationAPI.logoutUser }),
  register: () =>
    mutationOptions({
      mutationFn: authenticationAPI.registerUser,
    }),
}

export const authenticationQuery = {
  user: () =>
    queryOptions({
      queryKey: ["auth", "user"],
      queryFn: authenticationAPI.getUser,
      retry: false,
      staleTime: 60 * 1000,
      networkMode: "always",
    }),
}
