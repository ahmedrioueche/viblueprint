import type { Component } from 'vue'
import ConfirmModal from '@/app/modals/ConfirmModal.vue'
import DeleteProjectModal from '@/app/modals/DeleteProjectModal.vue'
import RegenerateBlueprintModal from '@/app/modals/RegenerateBlueprintModal.vue'
import ResetOnboardingModal from '@/app/modals/ResetOnboardingModal.vue'

export const modalRegistry = {
  confirm: ConfirmModal,
  deleteProject: DeleteProjectModal,
  regenerateBlueprint: RegenerateBlueprintModal,
  resetOnboarding: ResetOnboardingModal,
} as const satisfies Record<string, Component>

export type ModalId = keyof typeof modalRegistry

export type ModalPropsMap = {
  confirm: {
    title: string
    message: string
    confirmLabel?: string
    cancelLabel?: string
    variant?: 'danger' | 'primary'
    onResolve?: (value: boolean) => void
  }
  deleteProject: {
    projectName: string
    onConfirm: () => void | Promise<void>
  }
  regenerateBlueprint: {
    projectName: string
    onConfirm: () => void | Promise<void>
  }
  resetOnboarding: {
    onConfirm: () => void | Promise<void>
  }
}
