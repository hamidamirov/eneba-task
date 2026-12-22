// Adjacent swaps cost one edit. Only compare words of similar length.
function edits(a: string, b: string) {
  const rows = Array.from({length: a.length + 1}, (_, i) =>
    Array.from({length: b.length + 1}, (_, j) => i || j))
  for (let i=1; i<=a.length; i++) {
    for (let j=1; j<=b.length; j++) {
      rows[i][j] = Math.min(rows[i-1][j]+1, rows[i][j-1]+1,
        rows[i-1][j-1]+Number(a[i-1] !== b[j-1]))
      if (i>1 && j>1 && a[i-1]===b[j-2] && a[i-2]===b[j-1])
        rows[i][j] = Math.min(rows[i][j], rows[i-2][j-2]+1)
    }
  }
  return rows[a.length][b.length]
}

const normalize = (text: string) => text.toLowerCase().replace(/['’]/g,'')
  .replace(/[^\p{L}\p{N}]+/gu,' ').trim()

export function searchRank(title: string, query: string) {
  if (!query.trim()) return 0
  const name = normalize(title), q = normalize(query)
  if (!q) return Infinity
  if (name === q) return 0
  if (name.startsWith(q)) return 1
  if (name.includes(' '+q)) return 2
  if (q.length>=3 && name.includes(q)) return 3

  const words = name.split(' ')
  let score = 4
  for (const term of q.split(' ')) {
    const limit = /[0-9]/.test(term) ? 0 : term.length >= 5 ? 2 : term.length === 4 ? 1 : 0
    let best = Infinity
    for (const word of words) {
      if (word === term) { best=0; break }
      if (word.startsWith(term) || (term.length>=3 && word.includes(term))) best=Math.min(best,1)
      if (!limit || word.length<4 || Math.abs(word.length-term.length)>limit) continue
      const d = edits(term,word)
      if (d<=limit && d*3<=Math.max(word.length,term.length)) best=Math.min(best, d*5)
    }
    if (!Number.isFinite(best)) return Infinity
    score+=best
  }
  return score
}
