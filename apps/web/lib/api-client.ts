import axios from "axios"

export const server = axios.create({
  baseURL: process.env.NEXT_PUBLIC_SERVER_URL || "http://localhost:8000",
  headers: { Accept: "application/json" },
  withCredentials: true,
  withXSRFToken: true,
})

export const api = axios.create({
  baseURL: process.env.NEXT_PUBLIC_API_URL || "http://localhost:8000",
  headers: { Accept: "application/json" },
  withCredentials: true,
  withXSRFToken: true,
})

export async function initializeCsrf() {
  await server.get("/sanctum/csrf-cookie")
}
