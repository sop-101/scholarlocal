"""
ScholarLocal - TF-IDF + Cosine Similarity (pure Python, no libraries needed)

Same logic as src/lib/tfidf.ts in the ScholarLocal repo:
  TF     = (times the word appears in the document) / (total words in the document)
  IDF    = ln((N + 1) / (df + 1)) + 1        N  = number of studies
                                             df = number of studies that contain the word
  Weight = TF * IDF
  Cosine = (A . B) / (|A| * |B|)             1.0 = very similar, 0.0 = nothing in common
"""

import math
import re
import unicodedata
from dataclasses import dataclass, field


# ---------------------------------------------------------------------------
# Data
# ---------------------------------------------------------------------------
@dataclass
class Study:
    id: str
    title: str
    abstract: str = ""
    authors: str = ""
    program: str = ""
    keywords: list = field(default_factory=list)


STOP_WORDS = {
    "a", "an", "and", "are", "as", "at", "be", "by", "for", "from", "in", "is",
    "it", "of", "on", "or", "that", "the", "their", "this", "to", "using", "with",
}


# ---------------------------------------------------------------------------
# Step 1: Text -> tokens (words)
# ---------------------------------------------------------------------------
def normalize_token(token: str) -> str:
    """Very simple stemming: systems -> system, tracking -> track."""
    if len(token) > 5 and token.endswith("ing"):
        return token[:-3]
    if len(token) > 4 and token.endswith("ed"):
        return token[:-2]
    if len(token) > 4 and token.endswith("es"):
        return token[:-2]
    if len(token) > 3 and token.endswith("s"):
        return token[:-1]
    return token


def tokenize(text: str) -> list:
    text = unicodedata.normalize("NFKD", text).lower()
    text = re.sub(r"[\u0300-\u036f]", "", text)      # remove accents
    words = re.split(r"[^a-z0-9]+", text)             # keep only letters/numbers
    return [
        normalize_token(w)
        for w in words
        if len(w) > 1 and w not in STOP_WORDS
    ]


def document_tokens(study: Study) -> list:
    """Title counts 3x and keywords 2x, so they matter more than the abstract."""
    keywords = " ".join(study.keywords)
    text = " ".join([
        study.title, study.title, study.title,
        keywords, keywords,
        study.abstract,
        study.authors,
        study.program,
    ])
    return tokenize(text)


# ---------------------------------------------------------------------------
# Step 2: TF-IDF vectors
# ---------------------------------------------------------------------------
def build_idf(token_sets: list) -> dict:
    n = len(token_sets)
    document_frequency = {}
    for tokens in token_sets:
        for token in set(tokens):                     # count once per document
            document_frequency[token] = document_frequency.get(token, 0) + 1
    return {
        token: math.log((n + 1) / (df + 1)) + 1
        for token, df in document_frequency.items()
    }


def vectorize(tokens: list, idf: dict) -> dict:
    counts = {}
    for token in tokens:
        counts[token] = counts.get(token, 0) + 1

    length = max(len(tokens), 1)
    vector = {}
    for token, count in counts.items():
        if token in idf:                              # words not in any study are ignored
            vector[token] = (count / length) * idf[token]
    return vector


# ---------------------------------------------------------------------------
# Step 3: Cosine similarity
# ---------------------------------------------------------------------------
def cosine_similarity(left: dict, right: dict) -> float:
    dot_product = sum(value * right.get(token, 0.0) for token, value in left.items())
    left_magnitude = math.sqrt(sum(v * v for v in left.values()))
    right_magnitude = math.sqrt(sum(v * v for v in right.values()))
    if left_magnitude == 0 or right_magnitude == 0:
        return 0.0
    return dot_product / (left_magnitude * right_magnitude)


def build_vectors(studies: list):
    token_sets = [document_tokens(s) for s in studies]
    idf = build_idf(token_sets)
    return idf, [vectorize(tokens, idf) for tokens in token_sets]


# ---------------------------------------------------------------------------
# Search + related studies
# ---------------------------------------------------------------------------
def rank_studies(studies: list, query: str) -> list:
    """Return [(study_id, score), ...] from best to worst match. Score 0 is dropped."""
    if not query.strip() or not studies:
        return []

    idf, vectors = build_vectors(studies)
    query_vector = vectorize(tokenize(query), idf)

    results = [
        (study.id, cosine_similarity(query_vector, vector))
        for study, vector in zip(studies, vectors)
    ]
    results = [r for r in results if r[1] > 0]
    return sorted(results, key=lambda r: r[1], reverse=True)


def build_related_study_index(studies: list, limit: int = 3) -> dict:
    """For each study, return its most similar studies (not including itself)."""
    _, vectors = build_vectors(studies)
    index = {}
    for i, study in enumerate(studies):
        scored = [
            (other.id, cosine_similarity(vectors[i], vectors[j]))
            for j, other in enumerate(studies)
            if i != j
        ]
        scored = [r for r in scored if r[1] > 0]
        index[study.id] = sorted(scored, key=lambda r: r[1], reverse=True)[:limit]
    return index


# ---------------------------------------------------------------------------
#to run the code "python algo\TF-IDF.py"
# ---------------------------------------------------------------------------
if __name__ == "__main__":
    studies = [
        Study("1", "Barangay Health Awareness Web System",
              "A web system that shares health information for residents.",
              "A", "DIT", ["health", "web", "barangay"]),
        Study("2", "Inventory Management System for a Small Store",
              "Tracks stock, sales and suppliers using a database.",
              "B", "DIT", ["inventory", "sales"]),
        Study("3", "Mobile Health Monitoring App",
              "An Android app that records daily health data of patients.",
              "C", "DIT", ["health", "mobile", "android"]),
    ]
    titles = {s.id: s.title for s in studies}

    query = input("Search: ").strip() or "health web system"
    print(f"\nResults for '{query}':")
    for study_id, score in rank_studies(studies, query):
        print(f"  {score:.4f}  {titles[study_id]}")

    print("\nRelated studies:")
    for study_id, related in build_related_study_index(studies).items():
        print(f"  {titles[study_id]}")
        for rid, score in related:
            print(f"      -> {score:.4f}  {titles[rid]}")