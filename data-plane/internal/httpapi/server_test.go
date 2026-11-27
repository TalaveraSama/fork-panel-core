package httpapi

import (
	"context"
	"io"
	"net/http"
	"net/http/httptest"
	"net/url"
	"strings"
	"testing"
	"time"

	"github.com/TalaveraSama/fork-panel-core/data-plane/internal/cache"
	"github.com/TalaveraSama/fork-panel-core/data-plane/internal/token"
)

func testServer(t *testing.T) (*Server, string) {
	t.Helper()
	origin := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		_, _ = w.Write([]byte("0123456789abcdef"))
	}))
	t.Cleanup(origin.Close)

	u, _ := url.Parse(origin.URL)
	c, err := cache.New(cache.Options{
		Dir:          t.TempDir(),
		TTL:          time.Minute,
		MaxBytes:     1 << 20,
		AllowedHosts: []string{u.Hostname()},
		AllowPrivate: true,
	})
	if err != nil {
		t.Fatal(err)
	}

	signer, err := token.NewSigner("0123456789abcdef0123456789abcdef", time.Minute)
	if err != nil {
		t.Fatal(err)
	}

	raw, err := signer.Issue(token.Claims{
		StreamID: "s1", LineID: "l1", SessionID: "sess1", URL: origin.URL + "/seg.ts",
	})
	if err != nil {
		t.Fatal(err)
	}

	return New(signer, c), raw
}

func TestSegmentAndRange(t *testing.T) {
	server, raw := testServer(t)
	ts := httptest.NewServer(server.Handler())
	defer ts.Close()

	resp, err := http.Get(ts.URL + "/v1/segments/" + raw)
	if err != nil {
		t.Fatal(err)
	}
	defer resp.Body.Close()
	if resp.StatusCode != http.StatusOK {
		t.Fatalf("status = %d", resp.StatusCode)
	}

	req, _ := http.NewRequest(http.MethodGet, ts.URL+"/v1/segments/"+raw, nil)
	req.Header.Set("Range", "bytes=0-3")
	rangeResp, err := http.DefaultClient.Do(req)
	if err != nil {
		t.Fatal(err)
	}
	defer rangeResp.Body.Close()
	if rangeResp.StatusCode != http.StatusPartialContent {
		t.Fatalf("range status = %d", rangeResp.StatusCode)
	}
	body, err := io.ReadAll(rangeResp.Body)
	if err != nil {
		t.Fatal(err)
	}
	t.Logf("range headers=%v body=%q", rangeResp.Header, body)
	if string(body) != "0123" {
		t.Fatalf("range body = %q", body)
	}
}

func TestInvalidGrant(t *testing.T) {
	server, _ := testServer(t)
	ts := httptest.NewServer(server.Handler())
	defer ts.Close()

	resp, err := http.Get(ts.URL + "/v1/segments/not-a-token")
	if err != nil {
		t.Fatal(err)
	}
	defer resp.Body.Close()
	if resp.StatusCode != http.StatusUnauthorized {
		t.Fatalf("status = %d", resp.StatusCode)
	}
}

func TestHealth(t *testing.T) {
	server, _ := testServer(t)
	ts := httptest.NewServer(server.Handler())
	defer ts.Close()

	resp, err := http.Get(ts.URL + "/healthz")
	if err != nil {
		t.Fatal(err)
	}
	defer resp.Body.Close()
	if resp.StatusCode != http.StatusOK {
		t.Fatalf("status = %d", resp.StatusCode)
	}
}

var _ = context.Background
var _ = strings.Contains
