# Next.js template

## API and client libraries

The clients in `lib/api-client.ts` use `http://localhost:8000` by default. Set
`NEXT_PUBLIC_SERVER_URL` in `.env.local` to the Laravel server's origin for
registration and the CSRF cookie, and `NEXT_PUBLIC_API_URL` for API requests.
Use origins without `/api`; API routes can be requested as `/api/v1/user`.

For Sanctum's cookie-based authentication, call `initializeCsrf()` before login,
registration, or other state-changing requests that need an initial CSRF cookie.
The client sends credentials and the XSRF token automatically. The frontend and
API must use compatible hostnames, and Laravel's stateful domains, session cookie,
and credentialed CORS settings must be configured for the deployment.

TanStack Query is available through the root provider, with devtools in development.
Use `toast` from `sonner` for notifications; the toaster is mounted globally.
React Hook Form, `@hookform/resolvers`, and Zod can be imported directly in forms;
they do not need a global provider.

This is a Next.js template with shadcn/ui.

## Adding components

To add components to your app, run the following command:

```bash
npx shadcn@latest add button
```

This will place the ui components in the `components` directory.

## Using components

To use the components in your app, import them as follows:

```tsx
import { Button } from "@/components/ui/button";
```
