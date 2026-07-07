export type BlueprintCompareSystem = {
  id: number
  slug: string
  name: string
  category: string
}

export type BlueprintCompareChangedSystem = BlueprintCompareSystem & {
  changedFields: string[]
}

export type BlueprintCompareSide = {
  id: number
  version: number
  status: string
  generatedAt: string | null
}

export type BlueprintComparison = {
  from: BlueprintCompareSide
  to: BlueprintCompareSide
  summary: {
    addedCount: number
    removedCount: number
    changedCount: number
    unchangedCount: number
  }
  added: BlueprintCompareSystem[]
  removed: BlueprintCompareSystem[]
  changed: BlueprintCompareChangedSystem[]
  unchanged: BlueprintCompareSystem[]
}
