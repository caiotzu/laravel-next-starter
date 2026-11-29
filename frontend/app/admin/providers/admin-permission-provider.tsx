"use client"

import { createContext, useContext, useMemo } from "react"

import { usePathname } from "next/navigation"

import { useUserAdmin } from "@/hooks/use-user-admin"
import { protectedRoutes } from "@/routes/routes"

type PermissionContextType = {
  can: (permission: string) => boolean
  permissions: Set<string>
  isLoading: boolean
}

const PermissionContext = createContext<PermissionContextType>({
  can: () => false,
  permissions: new Set(),
  isLoading: true,
})

/**
 * O layout do Admin é compartilhado por TODAS as rotas do grupo, inclusive as
 * públicas (`/admin`, `/admin/esqueceu-senha`, `/admin/primeiro-acesso`,
 * `/admin/redefinir-senha`) — que não exigem sessão Admin. Chamar
 * `/admin/me` nessas rotas sempre retornaria 401, e proxyAdminRequest
 * redirecionaria para "/admin" (ver lib/proxy-admin.ts), derrubando o usuário
 * de `/admin/primeiro-acesso?token=...` de volta para o login antes dele
 * conseguir definir a senha. Por isso só chama `/admin/me` quando a rota exige sessão.
 *
 * Reaproveita a mesma lista de rotas do proxy.ts (routes/routes.ts)
 * para decidir se a rota atual realmente exige permissões.
 */
function exigePermissoesAdmin(pathname: string): boolean {
  return protectedRoutes.some(
    (route) =>
      route.contexto === "admin" &&
      route.protected &&
      route.regex?.test(pathname)
  )
}

export function AdminPermissionProvider({ children }: { children: React.ReactNode }) {
  const pathname = usePathname()
  const precisaDePermissoes = exigePermissoesAdmin(pathname)

  const { data, isLoading } = useUserAdmin({ enabled: precisaDePermissoes })

  const permissionSet = useMemo(
    () => new Set(data?.permissoes ?? []),
    [data?.permissoes]
  )

  const value = useMemo(() => ({
    permissions: permissionSet,
    isLoading: precisaDePermissoes ? isLoading : false,
    can: (permission: string) => permissionSet.has(permission),
  }), [permissionSet, isLoading, precisaDePermissoes])

  return (
    <PermissionContext.Provider value={value}>
      {children}
    </PermissionContext.Provider>
  )
}

export const useAdminPermission = () => useContext(PermissionContext)
