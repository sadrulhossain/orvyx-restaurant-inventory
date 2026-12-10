import { useQuery } from '@tanstack/react-query'
import { useMemo } from 'react'
import { Link, useParams } from 'react-router'
import { api } from '../api'
import { CrudPage } from '../components/CrudPage'
import { stocktakeLinesConfig } from '../modules'

/** Count the items of one stocktake. The system quantity appears only after the count is submitted. */
export function StocktakeLinesPage() {
  const { id = '' } = useParams()
  const config = useMemo(() => stocktakeLinesConfig(id), [id])
  const stocktake = useQuery({ queryKey: ['stocktake', id], queryFn: async () => ((await api.request('GET', `/v1/stocktakes/${id}`)) as { data: { number: string; status: string; storage_area: string } }).data })

  return (
    <div className="space-y-2">
      <Link to="/stocktakes" className="text-sm text-primary-700 underline">
        Back to stocktakes
      </Link>
      <p className="text-ink-muted">{stocktake.data ? `Stocktake ${stocktake.data.number}: ${stocktake.data.storage_area} (${stocktake.data.status})` : ' '}</p>
      <CrudPage config={config} />
    </div>
  )
}
