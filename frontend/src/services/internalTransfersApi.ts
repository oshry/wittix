export type TransferListItem = {
  id: number
  uid: string
  status: string
  amount: number
  fee_amount: number
  currency_code: string
  created_at: string
  executed_at: string | null
  sender_account: { id: number; number: string; name: string; type: string }
  receiver_account: { id: number; number: string; name: string; type: string }
}

export type TransferDetails = {
  id: number
  uid: string
  status: string
  amount: number
  currency_code: string
  created_at: string
  executed_at: string | null
  fee: { charged_fee: number; refund_fee: number; default_fee: number }
  sender_balance: {
    id: number
    currency_code: string
    available_balance: number
    locked_fund_balance: number
    locked_fee_balance: number
  }
  receiver_balance: {
    id: number
    currency_code: string
    available_balance: number
  }
  exchange: {
    source_currency: string | null
    target_currency: string | null
    source_amount: number | null
    target_amount: number | null
    quote_reference: string | null
  }
}

export type ExchangeQuote = {
  quote_reference: string
  source_currency: string
  target_currency: string
  source_amount: number
  target_amount: number
  fee_amount: number
  rate: number
  status: string
}

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? 'http://localhost:8000/api'

async function http<T>(url: string, init?: RequestInit): Promise<T> {
  const response = await fetch(`${API_BASE}${url}`, {
    headers: { 'Content-Type': 'application/json', ...(init?.headers ?? {}) },
    ...init,
  })

  if (!response.ok) {
    let message = response.statusText
    try {
      const payload = await response.json()
      message = payload.message ?? message
    } catch {
      // Ignore JSON parsing failures.
    }
    throw new Error(message)
  }

  return response.json() as Promise<T>
}

export const internalTransfersApi = {
  list: () => http<{ items: TransferListItem[]; count: number; limit: number; offset: number }>('/transfers/internal/list'),
  details: (id: number) => http<TransferDetails>(`/transfers/internal/${id}`),
  create: (payload: {
    sender_account_id: number
    receiver_account_id: number
    sender_currency_code?: string
    receiver_currency_code?: string
    amount: number
    fee_amount?: number
  }) =>
    http<{ ok: boolean; id: number; uid: string; status: string }>('/transfers/internal/create', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  getExchangeQuote: (payload: {
    source_currency: string
    target_currency: string
    source_amount: number
  }) =>
    http<ExchangeQuote>('/transfers/internal/exchange/quote', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
}
