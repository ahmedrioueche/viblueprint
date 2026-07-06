import type { InjectionKey, Ref } from 'vue'
import type { Project } from '@/shared/types/project'

export const activeProjectKey: InjectionKey<Ref<Project | undefined>> = Symbol('activeProject')
