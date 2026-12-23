import { mutationOptions, queryOptions } from "@tanstack/react-query"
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

export const authenticationQuery = {
  user: () =>
    queryOptions({
      queryKey: ["auth", "user"],
      queryFn: authenticationAPI.getUser,
      retry: false,
      staleTime: 0,
      refetchOnMount: "always",
      networkMode: "always",
    }),
}
