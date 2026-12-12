type ApiFetchOptions = NonNullable<Parameters<typeof $fetch>[1]> & {
  skipAuthRedirect?: boolean
}

export interface ApiErrorResult {
  status: number
  title: string
  message: string
  fieldErrors: Record<string, string>
  isNetworkError: boolean
}

const DB_CONNECTION_PATTERN =
  /SQLSTATE\[HY000\]\s*\[2002\]|actively refused it|connection refused|unknown database|access denied for user|could not find driver|base table or view not found|database\s+['`"\w.-]+\s+does not exist/i

const TECHNICAL_LEAK_PATTERN =
  /SQLSTATE\[|PDOException|QueryException|\(Connection:\s*(?:mysql|pgsql|sqlite)|,\s*SQL:\s*(?:select|insert|update|delete)|Stack trace:|Illuminate\\|Symfony\\|\.php(?::\d+|\s+on line)|<!doctype\s+html|<html[\s>]|^\[(?:GET|POST|PUT|PATCH|DELETE)\]\s+"https?:\/\//i

const NETWORK_ERROR_PATTERN =
  /<no response>|failed to fetch|fetch failed|networkerror|network request failed|load failed|econnrefused|err_connection|econnreset|etimedout|enotfound/i

const TIMEOUT_ERROR_PATTERN = /timeout|timed out|aborterror|the operation was aborted/i

const GENERIC_SERVER_EXCEPTION_PATTERN =
  /^(?:server error|internal server error|call to undefined|trying to access|target class .* does not exist|undefined (?:variable|array key|property)|class ".*" not found)/i

const ENGLISH_VALIDATION_FALLBACKS: Array<[RegExp, string]> = [
  [/^The email has already been taken\.?$/i, 'Email ini sudah terdaftar.'],
  [/^The nim has already been taken\.?$/i, 'NIM/NPM ini sudah terdaftar.'],
  [/^The (.+) has already been taken\.?$/i, 'Nilai ini sudah digunakan.'],
  [/^The (.+) confirmation does not match\.?$/i, 'Konfirmasi kata sandi tidak cocok.'],
  [/^The (.+) must be at least (\d+) characters\.?$/i, 'Minimal harus terdiri dari $2 karakter.'],
  [/^The (.+) field must be at least (\d+) characters\.?$/i, 'Minimal harus terdiri dari $2 karakter.'],
  [/^The (.+) must be a valid email address\.?$/i, 'Format email tidak valid.'],
  [/^The (.+) field must be a valid email address\.?$/i, 'Format email tidak valid.'],
  [/^The (.+) must be a valid URL\.?$/i, 'Format URL tidak valid (gunakan awalan https://).'],
  [/^The (.+) field must be a valid URL\.?$/i, 'Format URL tidak valid (gunakan awalan https://).'],
  [/^The (.+) field is required\.?$/i, 'Kolom ini wajib diisi.'],
  [/^The selected (.+) is invalid\.?$/i, 'Pilihan yang dipilih tidak valid.'],
  [/^The (.+) failed to upload\.?$/i, 'Berkas gagal diunggah. Periksa ukuran dan format berkas.'],
]

function stripLaravelMoreErrorsSuffix(msg: string): string {
  return msg.replace(/\s*\(and \d+ more errors?\)\s*$/i, '').trim()
}

function cleanValidationMessage(msg: string): string {
  const cleaned = stripLaravelMoreErrorsSuffix(msg)
  for (const [pattern, replacement] of ENGLISH_VALIDATION_FALLBACKS) {
    if (pattern.test(cleaned)) {
      return cleaned.replace(pattern, replacement)
    }
  }
  return cleaned
}

function sanitizeRawError(
  status: number | undefined,
  rawMessage: string | undefined,
  fieldErrors: Record<string, string>,
  fallback: string,
  errName?: string
): ApiErrorResult {
  const raw = (rawMessage || '').trim()
  const firstFieldMsg = Object.values(fieldErrors).find(Boolean) || ''

  const hasNetworkSignal =
    errName === 'FetchError'
      ? status === undefined || status === 0 || NETWORK_ERROR_PATTERN.test(raw)
      : (status === undefined || status === 0) &&
        (!raw || NETWORK_ERROR_PATTERN.test(raw) || TIMEOUT_ERROR_PATTERN.test(raw))

  if (status === 0 || hasNetworkSignal) {
    if (TIMEOUT_ERROR_PATTERN.test(raw) || errName === 'AbortError') {
      return {
        status: 0,
        title: 'Koneksi Terputus',
        message: 'Permintaan ke server melebihi batas waktu. Periksa koneksi internet Anda lalu coba lagi.',
        fieldErrors,
        isNetworkError: true,
      }
    }
    return {
      status: 0,
      title: 'Server Tidak Terjangkau',
      message: 'Tidak dapat terhubung ke server Academate. Pastikan layanan backend aktif lalu coba lagi.',
      fieldErrors,
      isNetworkError: true,
    }
  }

  const resolvedStatus = status ?? 500

  if (DB_CONNECTION_PATTERN.test(raw)) {
    return {
      status: resolvedStatus,
      title: 'Layanan Database Bermasalah',
      message:
        'Server database belum aktif atau tidak dapat dijangkau. Pastikan layanan database dan backend berjalan, lalu coba lagi.',
      fieldErrors: {},
      isNetworkError: false,
    }
  }

  if (TECHNICAL_LEAK_PATTERN.test(raw)) {
    return {
      status: resolvedStatus,
      title: resolvedStatus >= 500 ? 'Gangguan Server' : 'Permintaan Gagal',
      message:
        resolvedStatus >= 500
          ? 'Terjadi gangguan pada layanan server. Silakan coba beberapa saat lagi.'
          : fallback,
      fieldErrors: resolvedStatus >= 500 ? {} : fieldErrors,
      isNetworkError: false,
    }
  }

  if (resolvedStatus >= 500) {
    const safe5xx =
      !raw || GENERIC_SERVER_EXCEPTION_PATTERN.test(raw)
        ? 'Terjadi gangguan pada layanan server. Silakan coba beberapa saat lagi.'
        : raw
    return {
      status: resolvedStatus,
      title: 'Gangguan Server',
      message: safe5xx,
      fieldErrors: {},
      isNetworkError: false,
    }
  }

  if (resolvedStatus === 422) {
    const isGeneric422 = /^(?:the given data was invalid\.?|validation failed\.?)$/i.test(raw)
    const stripped = raw ? cleanValidationMessage(raw) : ''
    let message = firstFieldMsg || stripped || fallback
    if (stripped && !isGeneric422) {
      message = stripped
    } else if (Object.keys(fieldErrors).length > 1) {
      message = 'Beberapa kolom belum valid. Periksa kembali isian yang ditandai.'
    }
    return {
      status: 422,
      title: 'Periksa Kembali Isian',
      message,
      fieldErrors,
      isNetworkError: false,
    }
  }

  if (resolvedStatus === 401) {
    return {
      status: 401,
      title: 'Sesi Berakhir',
      message:
        raw && !/^unauthenticated\.?$/i.test(raw)
          ? raw
          : 'Sesi Anda telah berakhir. Silakan masuk kembali.',
      fieldErrors,
      isNetworkError: false,
    }
  }

  if (resolvedStatus === 403) {
    return {
      status: 403,
      title: 'Akses Ditolak',
      message:
        raw && !/^this action is unauthorized\.?$/i.test(raw)
          ? raw
          : 'Anda tidak memiliki izin untuk melakukan tindakan ini.',
      fieldErrors,
      isNetworkError: false,
    }
  }

  if (resolvedStatus === 404) {
    return {
      status: 404,
      title: 'Data Tidak Ditemukan',
      message:
        !raw || /^(?:not found|no query results|the route .* could not be found)/i.test(raw)
          ? 'Data atau layanan yang diminta tidak ditemukan.'
          : raw,
      fieldErrors,
      isNetworkError: false,
    }
  }

  if (resolvedStatus === 413) {
    return {
      status: 413,
      title: 'Ukuran Berkas Terlalu Besar',
      message: 'Ukuran berkas melebihi batas maksimal yang diizinkan server.',
      fieldErrors,
      isNetworkError: false,
    }
  }

  if (resolvedStatus === 419) {
    return {
      status: 419,
      title: 'Sesi Kedaluwarsa',
      message: 'Sesi halaman telah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
      fieldErrors,
      isNetworkError: false,
    }
  }

  if (resolvedStatus === 429) {
    return {
      status: 429,
      title: 'Terlalu Banyak Percobaan',
      message: 'Terlalu banyak permintaan dalam waktu singkat. Tunggu beberapa saat lalu coba lagi.',
      fieldErrors,
      isNetworkError: false,
    }
  }

  return {
    status: resolvedStatus,
    title: 'Permintaan Gagal',
    message: raw || firstFieldMsg || fallback,
    fieldErrors,
    isNetworkError: false,
  }
}

export function extractApiError(err: unknown, fallback = 'Terjadi kesalahan pada server.'): ApiErrorResult {
  const anyErr = err as {
    name?: string
    status?: number
    statusCode?: number
    response?: { status?: number }
    data?: unknown
    message?: string
  }

  const status = anyErr?.statusCode ?? anyErr?.status ?? anyErr?.response?.status
  const rawData = anyErr?.data
  const dataObj =
    typeof rawData === 'object' && rawData !== null
      ? (rawData as { message?: string; errors?: Record<string, string[] | string> })
      : undefined
  const dataString = typeof rawData === 'string' ? rawData : undefined

  const fieldErrors: Record<string, string> = {}
  if (dataObj?.errors && typeof dataObj.errors === 'object') {
    for (const [key, val] of Object.entries(dataObj.errors)) {
      const first = Array.isArray(val) ? (val[0] ?? '') : String(val)
      if (first) {
        fieldErrors[key] = cleanValidationMessage(first)
      }
    }
  }

  const rawMsg = dataObj?.message || dataString || anyErr?.message
  return sanitizeRawError(status, rawMsg, fieldErrors, fallback, anyErr?.name)
}

export function useApi() {
  const config = useRuntimeConfig()
  const baseUrl = config.public.apiBaseUrl

  async function apiFetch<T = unknown>(
    path: string,
    options: ApiFetchOptions = {}
  ): Promise<T> {
    const auth = useAuthStore()
    const { skipAuthRedirect, ...fetchOptions } = options
    const headers: Record<string, string> = {
      Accept: 'application/json',
      ...(fetchOptions.headers as Record<string, string> | undefined),
    }

    if (auth.token) {
      headers.Authorization = `Bearer ${auth.token}`
    }

    try {
      return await $fetch<T>(path, {
        baseURL: baseUrl,
        ...fetchOptions,
        headers,
      })
    } catch (err: unknown) {
      const parsed = extractApiError(err)
      if (parsed.status === 401 && !skipAuthRedirect && !path.startsWith('/auth/')) {
        auth.clearSession()
        if (import.meta.client && window.location.pathname !== '/login') {
          await navigateTo('/login')
        }
      } else if (
        parsed.status === 403 &&
        !skipAuthRedirect &&
        typeof (err as { data?: { code?: unknown } })?.data?.code === 'string' &&
        (err as { data?: { code?: string } }).data?.code === 'PROFILE_INCOMPLETE'
      ) {
        if (import.meta.client && window.location.pathname !== '/complete-profile') {
          await navigateTo('/complete-profile')
        }
      }
      throw err
    }
  }

  async function downloadFile(path: string, fallbackName = 'berkas'): Promise<void> {
    const auth = useAuthStore()
    const url = path.startsWith('http') ? path : `${baseUrl}${path.startsWith('/') ? '' : '/'}${path}`
    let response: Response

    try {
      response = await fetch(url, {
        headers: {
          Accept: 'application/json',
          ...(auth.token ? { Authorization: `Bearer ${auth.token}` } : {}),
        },
      })
    } catch (err: unknown) {
      const parsed = extractApiError(err, 'Gagal mengunduh berkas.')
      throw new Error(parsed.message)
    }

    if (!response.ok) {
      let rawMsg = ''
      try {
        const text = await response.text()
        try {
          const json = JSON.parse(text) as { message?: string }
          if (json?.message) rawMsg = json.message
        } catch {
          rawMsg = text
        }
      } catch {
        // ignore response read failure
      }
      const parsed = sanitizeRawError(response.status, rawMsg, {}, 'Gagal mengunduh berkas.')
      throw new Error(parsed.message)
    }

    const disposition = response.headers.get('Content-Disposition') || ''
    let filename = fallbackName
    const utf8Match = disposition.match(/filename\*=UTF-8''([^;]+)/i)
    const quotedMatch = disposition.match(/filename="?([^"]+)"?/i)
    if (utf8Match?.[1]) {
      filename = decodeURIComponent(utf8Match[1])
    } else if (quotedMatch?.[1]) {
      filename = quotedMatch[1]
    }

    const blob = await response.blob()
    const objectUrl = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = objectUrl
    link.download = filename
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    URL.revokeObjectURL(objectUrl)
  }

  return {
    baseUrl,
    apiFetch,
    downloadFile,
  }
}
