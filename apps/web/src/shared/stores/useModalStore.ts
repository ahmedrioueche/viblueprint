import { defineStore } from 'pinia'
import { markRaw, ref } from 'vue'
import type { Component } from 'vue'
import {
  modalRegistry,
  type ModalId,
  type ModalPropsMap,
} from '@/app/modals/modalRegistry'

interface ActiveModalState<K extends ModalId = ModalId> {
  id: K
  component: Component
  props: ModalPropsMap[K]
}

export const useModalStore = defineStore('modal', () => {
  const active = ref<ActiveModalState | null>(null)

  function open<K extends ModalId>(id: K, props: ModalPropsMap[K]): void {
    active.value = {
      id,
      component: markRaw(modalRegistry[id]),
      props,
    }
  }

  function close(): void {
    active.value = null
  }

  function confirm(props: Omit<ModalPropsMap['confirm'], 'onResolve'>): Promise<boolean> {
    return new Promise((resolve) => {
      open('confirm', {
        ...props,
        onResolve: resolve,
      })
    })
  }

  return {
    active,
    open,
    close,
    confirm,
  }
})
