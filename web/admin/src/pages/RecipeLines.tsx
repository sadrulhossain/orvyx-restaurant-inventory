import { useQuery } from '@tanstack/react-query'
import { useMemo } from 'react'
import { Link, useParams } from 'react-router'
import { api } from '../api'
import { CrudPage } from '../components/CrudPage'
import { recipeLinesConfig } from '../modules'

/** The ingredient lines of one recipe, with the recipe's name and cost above them. */
export function RecipeLinesPage() {
  const { id = '' } = useParams()
  const config = useMemo(() => recipeLinesConfig(id), [id])
  const recipe = useQuery({ queryKey: ['recipe', id], queryFn: async () => ((await api.request('GET', `/v1/recipes/${id}`)) as { data: { name: string; cost_complete: boolean; missing_items: string[] } }).data })

  return (
    <div className="space-y-2">
      <Link to="/recipes" className="text-sm text-primary-700 underline">
        Back to recipes
      </Link>
      <p className="text-ink-muted">{recipe.data ? `Recipe: ${recipe.data.name}` : ' '}</p>
      <CrudPage config={config} />
    </div>
  )
}
