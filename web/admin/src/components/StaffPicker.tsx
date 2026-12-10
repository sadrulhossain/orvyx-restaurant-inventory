import { useQuery } from '@tanstack/react-query'
import { ApiError } from '@orvyx/api-client'
import { useEffect, useState } from 'react'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { useStaff } from '../auth/staff'
import { Icon } from './Icon'
import { IconButton } from './IconButton'
import { Modal } from './ConfirmDialog'
import { toast } from './Toast'

interface Staff {
  id: number
  name: string
}

/**
 * Top-bar control for shared stations (accounts holding `station_pins.identify`): who is typing. Pick a name, enter the PIN,
 * and entries made in the next ten minutes carry that person's name. It does not sign anyone in.
 */
export function StaffPicker() {
  const can = useAuth((s) => s.can('station_pins.identify'))
  const { name, expiresAt, set, clear } = useStaff()
  const [open, setOpen] = useState(false)
  const [userId, setUserId] = useState('')
  const [pin, setPin] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const staff = useQuery({
    queryKey: ['station-staff'],
    enabled: can && open,
    queryFn: async () => ((await api.request('GET', '/v1/station/staff')) as { data: Staff[] }).data,
  })

  // Forget the person when the token runs out.
  useEffect(() => {
    if (expiresAt === null) return
    const timer = setTimeout(clear, Math.max(expiresAt - Date.now(), 0))

    return () => clearTimeout(timer)
  }, [expiresAt, clear])

  if (!can) return null

  const close = () => {
    setOpen(false)
    setPin('')
    setError('')
  }

  const submit = async () => {
    setBusy(true)
    setError('')

    try {
      const res = (await api.request('POST', '/v1/station/identify', { body: { user_id: Number(userId), pin } })) as { data: { token: string; staff: Staff; expires_in: number } }
      set(res.data.token, res.data.staff.name, res.data.expires_in)
      toast.success(`Entries are now recorded for ${res.data.staff.name}`)
      close()
    } catch (e) {
      setPin('')
      setError(e instanceof ApiError && e.status === 423 ? 'This PIN is locked. Ask a manager to unlock it.' : 'That PIN is not right.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <>
      {name ? (
        <button type="button" className="btn btn-ghost !gap-2 !px-2" onClick={clear} title="Stop recording entries under this name">
          <Icon name="user" /> <span className="hidden max-w-32 truncate sm:inline">{name}</span> <span className="text-sm text-ink-muted">Not me</span>
        </button>
      ) : (
        <button type="button" className="btn btn-ghost !gap-2 !px-2" onClick={() => setOpen(true)}>
          <Icon name="user" /> <span className="hidden sm:inline">Who is typing?</span>
        </button>
      )}
      <Modal open={open} title="Who is typing?" onClose={close}>
        <form
          className="space-y-3"
          onSubmit={(e) => {
            e.preventDefault()
            if (userId && pin) void submit()
          }}
        >
          <label className="block">
            <span className="mb-1 block text-sm font-medium">Name</span>
            <select className="field" value={userId} onChange={(e) => setUserId(e.target.value)} required>
              <option value="">Choose…</option>
              {(staff.data ?? []).map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          </label>
          <label className="block">
            <span className="mb-1 block text-sm font-medium">PIN</span>
            <input className="field" type="password" inputMode="numeric" autoComplete="off" pattern="\d{4,6}" maxLength={6} value={pin} onChange={(e) => setPin(e.target.value)} required />
          </label>
          {error && (
            <p role="alert" className="text-sm text-danger">
              {error}
            </p>
          )}
          <div className="flex justify-end gap-2">
            <IconButton showText variant="secondary" icon="x" label="Cancel" onClick={close} />
            <IconButton showText variant="primary" icon="check" label="Continue" type="submit" disabled={busy || !userId || !pin} />
          </div>
        </form>
      </Modal>
    </>
  )
}
