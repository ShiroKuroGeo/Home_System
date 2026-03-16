export interface AuthResponse {
    token: string
    user: {
        id: number
        name: string
        username: string
        role: string
        balance: string
        unread_notifications: number
    }
}

export interface LoginForm {
    username: string
    password: string
}

export interface Transaction {
    id: number
    user_id: number
    description: string
    amount: number
    type: 'in' | 'out'
    category: string
    source: string
    date: string
    created_at: string
}

export interface Summary {
    totals: {
        total_in: number
        total_out: number
        total_transactions: number
    }
    byCategory: {
        category: string
        type: string
        total: number
        count: number
    }[]
}