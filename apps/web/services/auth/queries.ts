import { mutationOptions } from "@tanstack/react-query"
import { authenticationAPI } from "./api"

export const authenticationMutation = {
  register: () =>
    mutationOptions({
      mutationFn: authenticationAPI.registerUser,
    }),
}
