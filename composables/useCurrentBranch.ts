export const useCurrentBranch = () => {
  const branchId = useState<number | null>('currentBranchId', () => null)
  const accessAll = useState<boolean>('accessAllBranches', () => false)
  const user = useState<any>('currentUser', () => null)

  const initBranch = () => {
    if (import.meta.client) {
      // 1. Try to load user info
      const storedUser = sessionStorage.getItem('user_info') || localStorage.getItem('user_info')
      if (storedUser) {
        const u = JSON.parse(storedUser)
        user.value = u
        accessAll.value = u.access_all_branches == 1
        
        // 2. Determine initial branch
        const manualBranch = localStorage.getItem('selected_branch_id')
        
        if (parseInt(u.access_all_branches) === 1) {
             // Admin/Owner: Use manual selection if available, else user branch
             if (manualBranch && manualBranch !== 'null' && manualBranch !== 'NaN') {
                 const parsed = parseInt(manualBranch)
                 branchId.value = !isNaN(parsed) ? parsed : (u.branch_id ? parseInt(u.branch_id) : 1)
             } else {
                 branchId.value = u.branch_id ? parseInt(u.branch_id) : 1
             }
        } else {
             // Staff/Restricted: FORCE assigned branch
             // This fixes the bug where stale state from previous login prevents update
             if (u.branch_id) {
                 branchId.value = parseInt(u.branch_id)
                 // Sync storage to avoid confusion
                 localStorage.setItem('selected_branch_id', String(branchId.value))
             } else {
                 branchId.value = 1
             }
        }
      }
    }
  }

  const setBranch = (id: number | null) => {
    branchId.value = id
    if (import.meta.client) {
        if (id) {
            localStorage.setItem('selected_branch_id', String(id))
        } else {
            localStorage.removeItem('selected_branch_id')
        }
    }
  }

  return {
    branchId,
    accessAll,
    user,
    initBranch,
    setBranch
  }
}
