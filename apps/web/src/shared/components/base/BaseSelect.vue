<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

export interface SelectOption {
  value: string
  label: string
}

interface Props {
  id?: string
  label?: string
  ariaLabel?: string
  modelValue: string
  options: SelectOption[]
  placeholder?: string
  error?: string
  disabled?: boolean
  size?: 'sm' | 'md'
}

const props = withDefaults(defineProps<Props>(), {
  size: 'md',
  disabled: false,
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const open = ref(false)
const rootRef = ref<HTMLElement | null>(null)
const activeIndex = ref(0)

const sizeClasses = {
  sm: 'px-3 py-2 text-sm min-h-[2.25rem]',
  md: 'px-4 py-3 text-[0.9375rem] min-h-[2.75rem]',
} as const

const listItems = computed(() => {
  const items: SelectOption[] = []

  if (props.placeholder) {
    items.push({ value: '', label: props.placeholder })
  }

  items.push(...props.options)

  return items
})

const selectedOption = computed(() =>
  props.options.find((option) => option.value === props.modelValue),
)

const displayLabel = computed(() => {
  if (selectedOption.value) {
    return selectedOption.value.label
  }

  return props.placeholder ?? ''
})

const hasValue = computed(() => selectedOption.value !== undefined && props.modelValue !== '')

function syncActiveIndex(): void {
  const index = listItems.value.findIndex((item) => item.value === props.modelValue)
  activeIndex.value = index >= 0 ? index : 0
}

function toggle(): void {
  if (props.disabled) {
    return
  }

  open.value = !open.value

  if (open.value) {
    syncActiveIndex()
  }
}

function close(): void {
  open.value = false
}

function select(value: string): void {
  emit('update:modelValue', value)
  close()
}

function onDocumentPointerDown(event: PointerEvent): void {
  const target = event.target

  if (!(target instanceof Node) || !rootRef.value?.contains(target)) {
    close()
  }
}

function onKeydown(event: KeyboardEvent): void {
  if (props.disabled) {
    return
  }

  if (!open.value) {
    if (event.key === 'Enter' || event.key === ' ' || event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault()
      open.value = true
      syncActiveIndex()
    }

    return
  }

  switch (event.key) {
    case 'Escape':
      event.preventDefault()
      close()
      break
    case 'ArrowDown':
      event.preventDefault()
      activeIndex.value = Math.min(listItems.value.length - 1, activeIndex.value + 1)
      break
    case 'ArrowUp':
      event.preventDefault()
      activeIndex.value = Math.max(0, activeIndex.value - 1)
      break
    case 'Enter':
    case ' ':
      event.preventDefault()
      if (listItems.value[activeIndex.value]) {
        select(listItems.value[activeIndex.value].value)
      }
      break
    case 'Tab':
      close()
      break
  }
}

onMounted(() => {
  document.addEventListener('pointerdown', onDocumentPointerDown)
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onDocumentPointerDown)
})

watch(
  () => props.disabled,
  (disabled) => {
    if (disabled) {
      close()
    }
  },
)
</script>

<template>
  <div ref="rootRef" class="flex flex-col gap-2">
    <label v-if="label" :for="id" class="text-sm font-medium text-on-surface">{{ label }}</label>

    <div class="relative">
      <button
        :id="id"
        type="button"
        class="field-control flex w-full cursor-pointer items-center justify-between gap-2 text-left transition disabled:cursor-not-allowed"
        :class="[
          sizeClasses[size],
          {
            'field-invalid': error,
            'border-primary shadow-[0_0_0_3px_color-mix(in_srgb,var(--color-primary)_18%,transparent)]': open,
            'text-on-surface-variant': !hasValue,
            'text-on-surface': hasValue,
          },
        ]"
        :disabled="disabled"
        :aria-label="ariaLabel ?? label"
        :aria-expanded="open"
        aria-haspopup="listbox"
        :aria-invalid="!!error"
        :aria-describedby="error ? `${id}-error` : undefined"
        @click.stop="toggle"
        @keydown="onKeydown"
      >
        <span class="min-w-0 truncate">{{ displayLabel }}</span>
        <BaseIcon
          name="expand_more"
          :size="20"
          class="shrink-0 text-on-surface-variant transition-transform duration-200"
          :class="{ 'rotate-180': open }"
        />
      </button>

      <Transition name="select-drop">
        <ul
          v-if="open"
          class="absolute z-50 mt-1.5 max-h-60 w-full overflow-auto rounded-xl border border-outline-variant bg-surface-container-high p-1 shadow-elevated"
          role="listbox"
          :aria-labelledby="id"
        >
          <li v-for="(item, index) in listItems" :key="item.value || '__placeholder__'" role="presentation">
            <button
              type="button"
              role="option"
              class="flex w-full cursor-pointer items-center rounded-lg px-3 py-2.5 text-left text-sm transition hover:bg-surface-container-highest"
              :class="{
                'bg-primary/15 font-medium text-primary': modelValue === item.value,
                'bg-surface-container text-on-surface': activeIndex === index && modelValue !== item.value,
                'text-on-surface-variant': item.value === '' && modelValue !== item.value,
                'text-on-surface': item.value !== '' && modelValue !== item.value && activeIndex !== index,
              }"
              :aria-selected="modelValue === item.value"
              @click.stop="select(item.value)"
            >
              {{ item.label }}
            </button>
          </li>
        </ul>
      </Transition>
    </div>

    <p v-if="error" :id="`${id}-error`" class="m-0 text-[0.8125rem] text-error" role="alert">{{ error }}</p>
  </div>
</template>

<style scoped>
.select-drop-enter-active,
.select-drop-leave-active {
  transition:
    opacity 0.15s ease,
    transform 0.15s ease;
}

.select-drop-enter-from,
.select-drop-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
</style>
