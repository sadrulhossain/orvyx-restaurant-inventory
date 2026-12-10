import { create } from 'zustand'

/**
 * Who is typing at a shared station: the token from POST /v1/station/identify, in memory only. It is sent as `X-Staff-Token`
 * so entries carry that person's name, and it is dropped when it expires (the API keeps it ten minutes) or on "Not me".
 */
interface StaffState {
  token: string | null
  name: string | null
  /** Epoch ms. */
  expiresAt: number | null
  set: (token: string, name: string, expiresIn: number) => void
  clear: () => void
}

export const useStaff = create<StaffState>((set) => ({
  token: null,
  name: null,
  expiresAt: null,
  set: (token, name, expiresIn) => set({ token, name, expiresAt: Date.now() + expiresIn * 1000 }),
  clear: () => set({ token: null, name: null, expiresAt: null }),
}))

/** The header for the API client; nothing once the token has expired. */
export function staffHeaders(): Record<string, string> {
  const { token, expiresAt, clear } = useStaff.getState()

  if (!token || (expiresAt !== null && expiresAt <= Date.now())) {
    if (token) clear()

    return {}
  }

  return { 'X-Staff-Token': token }
}
