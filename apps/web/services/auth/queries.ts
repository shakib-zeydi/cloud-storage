import { mutationOptions } from "@tanstack/react-query"
import { authenticationAPI } from "./api"

export const authenticationMutation = {
  login: () =>
    mutationOptions({
      mutationFn: authenticationAPI.loginUser,
    }),
  register: () =>
    mutationOptions({
      mutationFn: authenticationAPI.registerUser,
    }),
}
