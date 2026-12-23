# Web application

## Production deployment

The application requires Node.js 20.9 or newer. From `apps/web`, install the
locked dependencies, configure the public API origins, and build and start the
production server:

```sh
npm ci
# Set NEXT_PUBLIC_SERVER_URL and NEXT_PUBLIC_API_URL for your deployment.
npm run build
npm run start
```

Use `.env.example` as a starting point for local configuration. In production,
set both values to the HTTPS origins reachable by users' browsers, without a
trailing `/api` path. If either is missing, its client falls back to
`http://localhost:8000`. These values are public and are embedded during
`npm run build`; changing them requires a new build. Do not put secrets in
`NEXT_PUBLIC_` variables. Check that no local `.env.local` overrides the
intended production values.

Run the server behind an HTTPS reverse proxy and configure Laravel's Sanctum
stateful domains, session cookies and credentialed CORS for the actual frontend
and API domains. Verify sign-in, Google sign-in, file uploads and downloads
against the deployed API before directing traffic to the application.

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
